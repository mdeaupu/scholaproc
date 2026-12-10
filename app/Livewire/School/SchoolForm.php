<?php

namespace App\Livewire\School;

use App\Models\FundingSource;
use App\Models\School;
use App\Services\SchoolService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Mary\Traits\Toast;

class SchoolForm extends Component
{
    use Toast;

    public ?School $school = null;

    public bool $isEdit = false;

    public string $npsn = '';

    public string $name = '';

    public ?string $account_name = null;

    public string $address = '';

    public ?string $postal_code = null;

    public string $phone_number = '';

    public ?string $email = null;

    public string $status = 'active';

    public bool $confirmingStatusSuspend = false;

    public bool $confirmingResetAccountEmail = false;

    public string $kop_pusat = '';

    public string $kop_provinsi = '';

    public string $kop_sub_wilayah = '';

    public string $password = '';

    public ?string $principal_name = null;

    public ?string $principal_nip = null;

    public array $funding_source_ids = [];

    public function mount(?School $school = null)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        if ($school && $school->exists) {
            $this->school = $school;
            $this->isEdit = true;

            $this->fill($school->toArray());

            $this->account_name = $school->account?->name ?? '';

            if ($school->setting) {
                $this->kop_pusat = $school->setting->kop_pusat;
                $this->kop_provinsi = $school->setting->kop_provinsi;
                $this->kop_sub_wilayah = $school->setting->kop_sub_wilayah ?? '';
            }

            $this->funding_source_ids = $school->fundingSources()->pluck('funding_sources.id')->all();
        }
    }

    protected function rules(): array
    {
        $rules = [
            'npsn' => 'required|numeric|digits:8|unique:schools,npsn,'.($this->school->id ?? 'NULL'),
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('schools', 'name')->ignore($this->school->id ?? 'NULL'),
            ],
            'account_name' => 'required|string|max:255',
            'address' => 'required|string',
            'postal_code' => 'nullable|string|max:10',
            'phone_number' => 'required|string|max:20',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('schools', 'email')->ignore($this->school->id ?? 'NULL'),
            ],
            'principal_name' => 'nullable|string|max:255',
            'principal_nip' => 'nullable|string|max:30',
            'funding_source_ids' => 'array',
            'funding_source_ids.*' => [
                Rule::exists('funding_sources', 'id')->where('is_active', true),
            ],
            'status' => 'required|in:active,suspended',
            'kop_pusat' => 'required|string|max:255',
            'kop_provinsi' => 'required|string|max:255',
            'kop_sub_wilayah' => 'nullable|string|max:255',
        ];

        if ($this->isEdit) {
            $rules['password'] = 'nullable|min:8';
        } else {
            $rules['password'] = 'required|min:8';
        }

        return $rules;
    }

    public function save(SchoolService $service)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->toast('error', 'Data belum lengkap!', 'Periksa field yang ditandai merah.',
                css: 'alert-error', icon: 'o-exclamation-circle');

            throw $e;
        }

        $this->persist($service);
    }

    public function confirmSuspend(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $this->confirmingStatusSuspend = true;
    }

    public function suspend(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $school = $this->school;

        DB::transaction(function () use ($school) {
            $school->update(['status' => 'suspended']);

            if ($school->account) {
                $school->account->update([
                    'status' => 'suspended',
                ]);
            }
        });

        $this->status = 'suspended';
        $this->confirmingStatusSuspend = false;
        $this->warning("Sekolah {$school->name} dan akun admin sekolah berhasil dinonaktifkan.");
    }

    public function activate(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $school = $this->school;

        DB::transaction(function () use ($school) {
            $school->update(['status' => 'active']);

            if ($school->account) {
                $school->account->update([
                    'status' => 'active',
                ]);
            }
        });

        $this->status = 'active';
        $this->success("Sekolah {$school->name} kini aktif kembali.");
    }

    public function confirmResetAccountEmail(): void
    {
        $account = $this->school?->account;

        if (! $account) {
            return;
        }

        if ($account->id === auth()->id()) {
            return;
        }

        try {
            Gate::authorize('resetEmail', $account);
        } catch (AuthorizationException $e) {
            return;
        }

        $this->confirmingResetAccountEmail = true;
    }

    public function resetAccountEmail(): void
    {
        $account = $this->school?->account;

        if (! $account) {
            return;
        }

        if ($account->id === auth()->id()) {
            return;
        }

        try {
            Gate::authorize('resetEmail', $account);
        } catch (AuthorizationException $e) {
            return;
        }

        $account->resetEmailBySuperadmin();

        $this->confirmingResetAccountEmail = false;

        $this->success("Email akun operator sekolah {$account->name} berhasil direset.");
    }

    protected function persist(SchoolService $service): void
    {
        $data = [
            'npsn' => $this->npsn,
            'name' => $this->name,
            'account_name' => $this->account_name,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'phone_number' => $this->phone_number,
            'email' => $this->email,
            'principal_name' => $this->principal_name,
            'principal_nip' => $this->principal_nip,
            'funding_source_ids' => $this->funding_source_ids,
            'status' => $this->status,
            'kop_pusat' => $this->kop_pusat,
            'kop_provinsi' => $this->kop_provinsi,
            'kop_sub_wilayah' => $this->kop_sub_wilayah,
            'password' => $this->password,
        ];

        if ($this->isEdit) {
            $service->update($this->school, $data);
            session()->flash('toast_success', 'Data sekolah dan kop surat berhasil diperbarui!');
        } else {
            $service->create($data);
            session()->flash('toast_success', 'Sekolah baru berhasil ditambahkan!');
        }

        $this->redirectRoute('schools.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.school.school-form', [
            'fundingSources' => FundingSource::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ])->title($this->isEdit ? 'Edit Sekolah' : 'Tambah Sekolah')->layout('layouts.app');
    }
}
