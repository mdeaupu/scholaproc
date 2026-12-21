<?php

use App\Livewire\Master\PackageCategoryIndex;
use App\Livewire\Notification\NotificationInbox;
use App\Livewire\Notification\NotificationManager;
use App\Livewire\Procurement\ProcurementRequestList;
use App\Livewire\Report\ReportViewer;
use App\Livewire\School\SchoolIndex;
use App\Models\Notification;
use App\Models\PackageCategory;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

describe('Pagination links - no duplicate URL prefix', function () {

    describe('SchoolIndex (/superadmin/schools)', function () {
        it('halaman 1 via HTTP tidak mengandung duplikasi prefix', function () {
            School::factory()->count(12)->create();
            $superadmin = User::factory()->superAdmin()->create();

            $response = actingAs($superadmin)->get(route('schools.index'));

            $response->assertStatus(200);
            $response->assertDontSee('/superadmin/superadmin/');
            $response->assertDontSee('href="superadmin');
        });

        it('halaman 2 via HTTP ?page=2 tidak mengandung duplikasi prefix', function () {
            School::factory()->count(12)->create();
            $superadmin = User::factory()->superAdmin()->create();

            $response = actingAs($superadmin)->get(route('schools.index', ['page' => 2]));

            $response->assertStatus(200);
            $response->assertDontSee('/superadmin/superadmin/');
            $response->assertDontSee('href="superadmin');
        });

        it('Livewire gotoPage(2) berpindah ke halaman 2 tanpa duplikasi prefix', function () {
            School::factory()->count(12)->create();
            $superadmin = User::factory()->superAdmin()->create();

            $component = Livewire::actingAs($superadmin)
                ->test(SchoolIndex::class);

            expect($component->viewData('schools')->currentPage())->toBe(1);

            $component->call('gotoPage', 2);

            expect($component->viewData('schools')->currentPage())->toBe(2);
            $component->assertDontSee('/superadmin/superadmin/');
            $component->assertDontSee('href="superadmin');
        });
    });

    describe('PackageCategoryIndex (/master/package-categories)', function () {
        it('halaman 1 via HTTP tidak mengandung duplikasi prefix /master/master/', function () {
            collect(range(1, 12))->each(fn ($i) => PackageCategory::factory()->create(['name' => 'Kategori Uji '.$i]));
            $superadmin = User::factory()->superAdmin()->create();

            $response = actingAs($superadmin)->get(route('master.package-categories'));

            $response->assertStatus(200);
            $response->assertDontSee('/master/master/');
            $response->assertDontSee('href="master');
        });

        it('halaman 2 via HTTP ?page=2 tidak mengandung duplikasi prefix', function () {
            collect(range(1, 12))->each(fn ($i) => PackageCategory::factory()->create(['name' => 'Kategori Uji '.$i]));
            $superadmin = User::factory()->superAdmin()->create();

            $response = actingAs($superadmin)->get(route('master.package-categories', ['page' => 2]));

            $response->assertStatus(200);
            $response->assertDontSee('/master/master/');
            $response->assertDontSee('href="master');
        });

        it('Livewire gotoPage(2) berpindah ke halaman 2 tanpa duplikasi prefix', function () {
            collect(range(1, 12))->each(fn ($i) => PackageCategory::factory()->create(['name' => 'Kategori Uji '.$i]));
            $superadmin = User::factory()->superAdmin()->create();

            $component = Livewire::actingAs($superadmin)
                ->test(PackageCategoryIndex::class);

            expect($component->viewData('categories')->currentPage())->toBe(1);

            $component->call('gotoPage', 2);

            expect($component->viewData('categories')->currentPage())->toBe(2);
            $component->assertDontSee('/master/master/');
            $component->assertDontSee('href="master');
        });
    });

    describe('ProcurementRequestList (/procurement-requests)', function () {
        it('halaman 1 via HTTP tidak mengandung duplikasi prefix', function () {
            $school = School::factory()->create();
            $user = User::factory()->school()->create(['school_id' => $school->id]);
            ProcurementRequest::factory()->count(12)->create(['school_id' => $school->id]);

            $response = actingAs($user)->get(route('procurement.index'));

            $response->assertStatus(200);
            $response->assertDontSee('/procurement-requests/procurement-requests/');
            $response->assertDontSee('href="procurement-requests');
        });

        it('halaman 2 via HTTP ?page=2 tidak mengandung duplikasi prefix', function () {
            $school = School::factory()->create();
            $user = User::factory()->school()->create(['school_id' => $school->id]);
            ProcurementRequest::factory()->count(12)->create(['school_id' => $school->id]);

            $response = actingAs($user)->get(route('procurement.index', ['page' => 2]));

            $response->assertStatus(200);
            $response->assertDontSee('/procurement-requests/procurement-requests/');
            $response->assertDontSee('href="procurement-requests');
        });

        it('Livewire nextPage() berpindah ke halaman 2 tanpa duplikasi prefix', function () {
            $school = School::factory()->create();
            $user = User::factory()->school()->create(['school_id' => $school->id]);
            ProcurementRequest::factory()->count(12)->create(['school_id' => $school->id]);

            $component = Livewire::actingAs($user)
                ->test(ProcurementRequestList::class);

            expect($component->viewData('requests')->currentPage())->toBe(1);

            $component->call('nextPage');

            expect($component->viewData('requests')->currentPage())->toBe(2);
            $component->assertDontSee('/procurement-requests/procurement-requests/');
            $component->assertDontSee('href="procurement-requests');
        });
    });

    describe('NotificationInbox (/notifications)', function () {
        it('halaman 1 via HTTP tidak mengandung duplikasi prefix /notifications/notifications/', function () {
            $school = School::factory()->create();
            $user = User::factory()->school()->create(['school_id' => $school->id]);
            $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

            Notification::factory()->count(16)->create([
                'procurement_request_id' => $pr->id,
                'channel' => Notification::CHANNEL_IN_APP,
                'recipient' => Notification::AUDIENCE_SCHOOL,
                'event_type' => 'verified',
            ]);

            $response = actingAs($user)->get(route('notifications.inbox'));

            $response->assertStatus(200);
            $response->assertDontSee('/notifications/notifications/');
            $response->assertDontSee('href="notifications');
        });

        it('halaman 2 via HTTP ?page=2 tidak mengandung duplikasi prefix', function () {
            $school = School::factory()->create();
            $user = User::factory()->school()->create(['school_id' => $school->id]);
            $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

            Notification::factory()->count(16)->create([
                'procurement_request_id' => $pr->id,
                'channel' => Notification::CHANNEL_IN_APP,
                'recipient' => Notification::AUDIENCE_SCHOOL,
                'event_type' => 'verified',
            ]);

            $response = actingAs($user)->get(route('notifications.inbox', ['page' => 2]));

            $response->assertStatus(200);
            $response->assertDontSee('/notifications/notifications/');
            $response->assertDontSee('href="notifications');
        });

        it('Livewire gotoPage(2) berpindah ke halaman 2 tanpa duplikasi prefix', function () {
            $school = School::factory()->create();
            $user = User::factory()->school()->create(['school_id' => $school->id]);
            $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

            Notification::factory()->count(16)->create([
                'procurement_request_id' => $pr->id,
                'channel' => Notification::CHANNEL_IN_APP,
                'recipient' => Notification::AUDIENCE_SCHOOL,
                'event_type' => 'verified',
            ]);

            $component = Livewire::actingAs($user)
                ->test(NotificationInbox::class);

            expect($component->viewData('notifications')->currentPage())->toBe(1);

            $component->call('gotoPage', 2);

            expect($component->viewData('notifications')->currentPage())->toBe(2);
            $component->assertDontSee('/notifications/notifications/');
            $component->assertDontSee('href="notifications');
        });
    });

    describe('NotificationManager (/notifications/whatsapp)', function () {
        it('halaman 1 via HTTP tidak mengandung duplikasi prefix', function () {
            $admin = User::factory()->admin()->create();
            ProcurementRequest::factory()->count(16)->create();

            Notification::factory()->count(16)->create();

            $response = actingAs($admin)->get(route('notifications.whatsapp'));

            $response->assertStatus(200);
            $response->assertDontSee('/notifications/notifications/');
            $response->assertDontSee('href="notifications');
        });

        it('Livewire gotoPage(2) berpindah ke halaman 2 tanpa duplikasi prefix', function () {
            $admin = User::factory()->admin()->create();
            ProcurementRequest::factory()->count(16)->create();

            Notification::factory()->count(16)->create();

            $component = Livewire::actingAs($admin)
                ->test(NotificationManager::class);

            expect($component->viewData('notifications')->currentPage())->toBe(1);

            $component->call('gotoPage', 2);

            expect($component->viewData('notifications')->currentPage())->toBe(2);
            $component->assertDontSee('/notifications/notifications/');
            $component->assertDontSee('href="notifications');
        });
    });

    describe('ReportViewer (/reports)', function () {
        it('halaman 1 via HTTP tidak mengandung duplikasi prefix /reports/reports/', function () {
            $admin = User::factory()->admin()->create();
            ProcurementRequest::factory()->count(12)->create();

            $response = actingAs($admin)->get(route('reports.index'));

            $response->assertStatus(200);
            $response->assertDontSee('/reports/reports/');
            $response->assertDontSee('href="reports');
        });

        it('halaman 2 via HTTP ?page=2 tidak mengandung duplikasi prefix', function () {
            $admin = User::factory()->admin()->create();
            ProcurementRequest::factory()->count(12)->create();

            $response = actingAs($admin)->get(route('reports.index', ['page' => 2]));

            $response->assertStatus(200);
            $response->assertDontSee('/reports/reports/');
            $response->assertDontSee('href="reports');
        });

        it('Livewire gotoPage(2) berpindah ke halaman 2 tanpa duplikasi prefix', function () {
            $admin = User::factory()->admin()->create();
            ProcurementRequest::factory()->count(12)->create();

            $component = Livewire::actingAs($admin)
                ->test(ReportViewer::class)
                ->set('perPage', 3);

            expect($component->viewData('transactions')->currentPage())->toBe(1);

            $component->call('gotoPage', 2);

            expect($component->viewData('transactions')->currentPage())->toBe(2);
            $component->assertDontSee('/reports/reports/');
            $component->assertDontSee('href="reports');
        });
    });
});
