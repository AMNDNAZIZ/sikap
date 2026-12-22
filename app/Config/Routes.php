<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes->get('/', 'Home::index');
$routes->get('/profil', 'Home::profil');
$routes->get('/tentang', 'Home::about');
$routes->get('/login', 'Auth::login');

// Public Guest Book (Buku Tamu)
$routes->get('buku-tamu', 'BukuTamu::index');
$routes->get('buku-tamu/umum', 'BukuTamu::formUmum');
$routes->post('buku-tamu/umum/store', 'BukuTamu::storeUmum');
$routes->get('buku-tamu/dinas', 'BukuTamu::formDinas');
$routes->post('buku-tamu/dinas/store', 'BukuTamu::storeDinas');
$routes->get('buku-tamu/sukses', 'BukuTamu::sukses');

// Public QR Code Verification
$routes->get('verify', 'Verify::index');
$routes->get('verify/cek', 'Verify::index/cek');
$routes->post('verify/cek', 'Verify::check');
$routes->get('verify/(:any)', 'Verify::index/$1');

$routes->get('activate', 'Activate::index');
$routes->post('activate/process', 'Activate::process');
$routes->post('activate/checkRenewal', 'Activate::checkRenewal');
$routes->post('activate/checkOnline', 'Activate::checkOnline');

// PWA Routes
$routes->get('manifest.json', 'Pwa::manifest');
$routes->get('service-worker.js', 'Pwa::serviceWorker');
$routes->get('offline.html', 'Pwa::offline');

// API Routes — untuk SIAKAD Sync Agent (PowerShell bridge dari komputer Dapodik)
// Tidak memerlukan session/CSRF — autentikasi via header X-Siakad-Sync-Token
$routes->post('api/dapodik/receive', 'Api\DapodikReceive::index');

$routes->post('/auth/attemptLogin', 'Auth::attemptLogin', ['filter' => 'ratelimit']);
$routes->get('/logout', 'Auth::logout');
$routes->match(['get', 'post'], '/auth/ping-session', 'Auth::pingSession'); // Keep session alive
$routes->match(['get', 'post'], '/ping-session', 'Auth::pingSession');
$routes->get('/auth/change-password-required', 'Auth::changePasswordRequired');
$routes->post('/auth/update-password-required', 'Auth::updatePasswordRequired');
$routes->get('berita', 'News::index');
$routes->get('berita/(:any)', 'News::view/$1');
$routes->get('/dashboard', 'Dashboard::index', ['filter' => 'auth']);

// ==================== ADMIN & GURU ROUTES ====================
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], function ($routes) {

    // Redirect alias /admin/dashboard -> /dashboard (mencegah error 404 dari tautan breadcrumb/riwayat lama)
    $routes->get('dashboard', function () {
        return redirect()->to(base_url('dashboard'));
    }, ['filter' => 'auth']);

    // Helper to apply auth filter to subgroups
    $auth1 = ['filter' => 'auth:1'];
    $auth12 = ['filter' => 'auth:1,2'];
    $auth13 = ['filter' => 'auth:1,3'];
    $auth123 = ['filter' => 'auth:1,2,3'];
    $auth126 = ['filter' => 'auth:1,2,6'];
    $auth17   = ['filter' => 'auth:1,7'];
    $auth127  = ['filter' => 'auth:1,2,7'];
    $auth1267 = ['filter' => 'auth:1,2,6,7'];
    $auth1237 = ['filter' => 'auth:1,2,3,7'];

    // 1. User Management (Admin & Principal)
    $routes->get('users', 'User::index', $auth12);
    $routes->get('users/create', 'User::create', $auth12);
    $routes->post('users/store', 'User::store', $auth12);
    $routes->get('users/edit/(:num)', 'User::edit/$1', $auth12);
    $routes->post('users/update/(:num)', 'User::update/$1', $auth12);

    // Session Management
    $routes->get('session-info', 'User::sessionInfo', $auth1);
    $routes->post('session-clean', 'User::sessionClean', $auth1);
    $routes->post('users/delete/(:num)', 'User::delete/$1', $auth12);
    $routes->get('users/reset-password/(:num)', 'User::resetPassword/$1', $auth12);
    $routes->get('users/reset-login/(:num)', 'User::resetLogin/$1', $auth12);

    // Audit Trail
    $routes->get('audit-logs', 'AuditLog::index', $auth12);
    $routes->get('audit-logs/(:num)', 'AuditLog::show/$1', $auth12);

    // Role & Permission Management (Admin Only)
    $routes->get('role-permission', 'RolePermission::index', $auth1);
    $routes->get('role-permission/edit/(:num)', 'RolePermission::edit/$1', $auth1);
    $routes->post('role-permission/update/(:num)', 'RolePermission::update/$1', $auth1);
    $routes->post('role-permission/create-role', 'RolePermission::createRole', $auth1);
    $routes->post('role-permission/delete/(:num)', 'RolePermission::deleteRole/$1', $auth1);

    // 2. Identitas & Pengaturan
    $routes->get('ekskul', 'Ekskul::index', $auth127);
    $routes->post('ekskul/store', 'Ekskul::store', $auth127);
    $routes->post('ekskul/update/(:num)', 'Ekskul::update/$1', $auth127);
    $routes->post('ekskul/delete/(:num)', 'Ekskul::delete/$1', $auth127);
    $routes->get('ekskul/pembina/(:num)', 'Ekskul::pembina/$1', $auth127);
    $routes->post('ekskul/pembina/store/(:num)', 'Ekskul::storePembina/$1', $auth127);
    $routes->post('ekskul/pembina/delete/(:num)', 'Ekskul::deletePembina/$1', $auth127);
    
    // Monitoring & Verifikasi Absensi Pembina Ekskul (Admin / Staf / Koordinator Guru)
    $routes->get('ekskul-absensi', 'EkskulAbsensi::index', $auth1237);
    $routes->post('ekskul-absensi/verify/(:num)', 'EkskulAbsensi::verify/$1', $auth1237);
    $routes->post('ekskul-absensi/batch-verify', 'EkskulAbsensi::batchVerify', $auth1237);
    $routes->get('ekskul-absensi/detail/(:num)/(:num)', 'EkskulAbsensi::detail/$1/$2', $auth1237);
    $routes->get('ekskul-absensi/print', 'EkskulAbsensi::printReport', $auth1237);
    
    // Ekskul Pembina (Guru/Pelatih)
    $routes->get('ekskul-pembina', 'EkskulPembina::index', ['filter' => 'auth:1,2,3,4,6,7,8']); // Allows Admin, Teacher, Coach, Pelatih
    $routes->get('ekskul-pembina/members/(:num)', 'EkskulPembina::members/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/storeMember/(:num)', 'EkskulPembina::storeMember/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/approveMember/(:num)', 'EkskulPembina::approveMember/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/syncMembers/(:num)', 'EkskulPembina::syncMembers/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/removeMember/(:num)', 'EkskulPembina::removeMember/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    
    $routes->get('ekskul-pembina/jurnal/(:num)', 'EkskulPembina::jurnal/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->get('ekskul-pembina/jurnal/create/(:num)', 'EkskulPembina::createJurnal/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/jurnal/store/(:num)', 'EkskulPembina::storeJurnal/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->get('ekskul-pembina/jurnal/edit/(:num)', 'EkskulPembina::editJurnal/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/jurnal/update/(:num)', 'EkskulPembina::updateJurnal/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/jurnal/delete/(:num)', 'EkskulPembina::deleteJurnal/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);

    $routes->get('ekskul-pembina/nilai/(:num)', 'EkskulPembina::nilai/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->get('ekskul-pembina/nilai/(:num)/(:num)', 'EkskulPembina::nilai/$1/$2', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->post('ekskul-pembina/nilai/store/(:num)', 'EkskulPembina::storeNilai/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->get('ekskul-pembina/nilai/print/(:num)/(:num)', 'EkskulPembina::printNilai/$1/$2', ['filter' => 'auth:1,2,3,4,6,7,8']);
    
    // Rekapitulasi Absensi Ekskul (Bulanan & Per Semester)
    $routes->get('ekskul-pembina/rekap/(:num)', 'EkskulPembina::rekap/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    $routes->get('ekskul-pembina/rekap/print/(:num)', 'EkskulPembina::printRekap/$1', ['filter' => 'auth:1,2,3,4,6,7,8']);
    
    $routes->get('school', 'School::index', $auth1267);
    $routes->post('school/update', 'School::update', $auth1267);
    $routes->get('academic-year', 'AcademicYear::index', $auth127);
    $routes->get('academic-year/create', 'AcademicYear::create', $auth127);
    $routes->post('academic-year/store', 'AcademicYear::store', $auth127);
    $routes->get('academic-year/set-active/(:num)', 'AcademicYear::setActive/$1', $auth127);
    $routes->post('academic-year/set-active/(:num)', 'AcademicYear::setActive/$1', $auth127);
    $routes->get('academic-year/edit/(:num)', 'AcademicYear::edit/$1', $auth127);
    $routes->post('academic-year/update/(:num)', 'AcademicYear::update/$1', $auth127);

    // Jenjang Master
    $routes->get('jenjang-master', 'JenjangMaster::index', $auth1);
    $routes->post('jenjang-master/store', 'JenjangMaster::store', $auth1);
    $routes->post('jenjang-master/delete/(:num)', 'JenjangMaster::delete/$1', $auth1);

    // Mapel Master
    $routes->get('mapel-master', 'MapelMaster::index', $auth12);
    $routes->post('mapel-master/store', 'MapelMaster::store', $auth12);
    $routes->post('mapel-master/delete/(:num)', 'MapelMaster::delete/$1', $auth12);


    // 3. Updater (Admin Only)
    $routes->get('updater', 'Updater::index', ['filter' => 'auth:1']);
    $routes->get('updater/check-online', 'Updater::checkOnlineUpdate', ['filter' => 'auth:1']);
    $routes->post('updater/patch-files', 'Updater::patchFiles', ['filter' => 'auth:1']);
    $routes->post('updater/apply-online', 'Updater::applyOnlineUpdate', ['filter' => 'auth:1']);
    $routes->post('updater/restore-database', 'Updater::restoreDatabase', ['filter' => 'auth:1']);

    // State-mutating updater endpoints — STRICT POST ONLY
    $routes->post('updater/run-migrations', 'Updater::runMigrations', ['filter' => 'auth:1']);
    $routes->post('updater/generate-patch', 'Updater::generatePatch', ['filter' => 'auth:1']);
    $routes->post('updater/generate-manifest', 'Updater::generateManifest', ['filter' => 'auth:1']);
    $routes->post('updater/backup-database', 'Updater::backupDatabase', ['filter' => 'auth:1']);
    $routes->post('updater/clean-backups', 'Updater::cleanBackups', ['filter' => 'auth:1']);

    // GET fallbacks for state-mutating endpoints (read-only warning notice, strictly NO MUTATION)
    $routes->get('updater/run-migrations', 'Updater::getNotAllowedNotice', ['filter' => 'auth:1']);
    $routes->get('updater/generate-patch', 'Updater::getNotAllowedNotice', ['filter' => 'auth:1']);
    $routes->get('updater/generate-manifest', 'Updater::getNotAllowedNotice', ['filter' => 'auth:1']);
    $routes->get('updater/backup-database', 'Updater::getNotAllowedNotice', ['filter' => 'auth:1']);
    $routes->get('updater/clean-backups', 'Updater::getNotAllowedNotice', ['filter' => 'auth:1']);

    // 4. Personalia & Kesiswaan (Admin & Principal)
    $routes->get('teachers', 'Teachers::index', $auth127);
    $routes->get('teachers/create', 'Teachers::create', $auth127);
    $routes->post('teachers/store', 'Teachers::store', $auth127);
    $routes->get('teachers/downloadTemplate', 'Teachers::downloadTemplate', $auth127);
    $routes->post('teachers/import', 'Teachers::import', $auth127);
    $routes->post('teachers/import-dapodik/preview', 'Teachers::importDapodikPreview', $auth127);
    $routes->post('teachers/import-dapodik', 'Teachers::importDapodik', $auth127);
    $routes->post('teachers/uploadDocument/(:num)', 'Teachers::uploadDocument/$1', $auth127);
    $routes->post('teachers/deleteDocument/(:num)', 'Teachers::deleteDocument/$1', $auth127);
    $routes->get('teachers/downloadDocument/(:num)', 'Teachers::downloadDocument/$1', $auth127);
    $routes->get('teachers/viewDocument/(:num)', 'Teachers::viewDocument/$1', $auth127);
    $routes->get('teachers/edit/(:num)', 'Teachers::edit/$1', $auth127);
    $routes->post('teachers/update/(:num)', 'Teachers::update/$1', $auth127);
    $routes->post('teachers/delete/(:num)', 'Teachers::delete/$1', $auth127);
    $routes->post('teachers/addEducation/(:num)', 'Teachers::addEducation/$1', $auth127);
    $routes->post('teachers/addTraining/(:num)', 'Teachers::addTraining/$1', $auth127);
    $routes->post('teachers/addCareer/(:num)', 'Teachers::addCareer/$1', $auth127);
    $routes->post('teachers/deleteSub/(:segment)/(:num)', 'Teachers::deleteSub/$1/$2', $auth127);
    $routes->post('teachers/toggle-active/(:num)', 'Teachers::toggleActive/$1', $auth127);

    $routes->get('students', 'Students::index', $auth127);
    $routes->get('students/create', 'Students::create', $auth127);
    $routes->post('students/store', 'Students::store', $auth127);
    $routes->get('students/edit/(:num)', 'Students::edit/$1', $auth127);
    $routes->post('students/update/(:num)', 'Students::update/$1', $auth127);
    $routes->post('students/delete/(:num)', 'Students::delete/$1', $auth127);
    $routes->get('students/show/(:num)', 'Students::show/$1', $auth127);
    $routes->post('students/import', 'Students::import', $auth127);
    $routes->post('students/confirm-import', 'Students::confirmImport', $auth127);
    $routes->get('students/download-template', 'Students::downloadTemplate', $auth127);
    $routes->post('students/export', 'Students::exportExcel', $auth127);
    $routes->get('students/export-preview-count', 'Students::exportPreviewCount', $auth127);

    // Student Map (Admin, Principal, Teacher)
    $routes->get('student-map', 'StudentMap::index', $auth123);
    $routes->get('student-map/get-data', 'StudentMap::getData', $auth123);
    $routes->get('student-map/statistics', 'StudentMap::statistics', $auth123);
    $routes->get('student-map/export', 'StudentMap::export', $auth123);

    $routes->get('classes', 'Classes::index', $auth127);
    $routes->get('classes/create', 'Classes::create', $auth127);
    $routes->post('classes/store', 'Classes::store', $auth127);
    $routes->get('classes/edit/(:num)', 'Classes::edit/$1', $auth127);
    $routes->post('classes/update/(:num)', 'Classes::update/$1', $auth127);
    $routes->post('classes/delete/(:num)', 'Classes::delete/$1', $auth127);
    $routes->get('classes/toggle-active/(:num)', 'Classes::toggleActive/$1', $auth127);

    $routes->get('active-classes', 'ActiveClasses::index', $auth127);
    $routes->post('active-classes/update/(:num)', 'ActiveClasses::update/$1', $auth127);

    $routes->get('placement', 'Placement::index', $auth127);
    $routes->post('placement/store', 'Placement::store', $auth127);

    $routes->get('promotions', 'Promotions::index', $auth127);
    $routes->get('promotions/fix-graduated', 'Promotions::fixGraduatedAccounts', $auth127);
    $routes->post('promotions/process', 'Promotions::process', $auth127);
    $routes->post('promotions/promote', 'Promotions::promote', $auth127);
    $routes->post('promotions/graduate', 'Promotions::graduate', $auth127);
    $routes->post('promotions/cancel', 'Promotions::cancel', $auth127);

    $routes->get('student-records', 'StudentRecords::index', $auth127);
    $routes->get('student-records/(:num)', 'StudentRecords::index/$1', $auth127);

    $routes->get('alumni', 'Alumni::index', $auth127);
    $routes->get('alumni/export-pdf', 'Alumni::exportPdf', $auth127);

    $routes->get('student-mutation', 'StudentMutation::index', $auth127);
    $routes->get('student-mutation/create', 'StudentMutation::create', $auth127);
    $routes->get('student-mutation/student-info/(:num)', 'StudentMutation::studentInfo/$1', $auth127);
    $routes->post('student-mutation/store', 'StudentMutation::store', $auth127);
    $routes->get('student-mutation/show/(:num)', 'StudentMutation::show/$1', $auth127);
    $routes->post('student-mutation/approve/(:num)', 'StudentMutation::approve/$1', $auth127);
    $routes->post('student-mutation/reject/(:num)', 'StudentMutation::reject/$1', $auth127);
    $routes->post('student-mutation/cancel/(:num)', 'StudentMutation::cancel/$1', $auth127);
    $routes->post('student-mutation/signed/upload/(:num)', 'StudentMutation::uploadSigned/$1', $auth127);
    $routes->get('student-mutation/signed/download/(:num)', 'StudentMutation::downloadSigned/$1', $auth127);
    $routes->get('student-mutation/print/(:num)', 'StudentMutation::print/$1', $auth127);
    $routes->post('student-mutation/delete/(:num)', 'StudentMutation::delete/$1', $auth127);

    // Wali Kelas Students (Guru only)
    $routes->get('wali-kelas-students', 'WaliKelasStudents::index', ['filter' => 'auth:3']);
    $routes->get('wali-kelas-students/detail/(:num)', 'WaliKelasStudents::detail/$1', ['filter' => 'auth:3']);
    $routes->post('wali-kelas-students/update/(:num)', 'WaliKelasStudents::update/$1', ['filter' => 'auth:3']);
    $routes->post('wali-kelas-students/export', 'WaliKelasStudents::exportExcel', ['filter' => 'auth:3']);

    $routes->get('sync-parents', 'AccountSync::syncParents', $auth12);

    // 5. Master Data (Admin & Principal)
    $routes->get('subjects', 'Subjects::index', $auth127);
    $routes->get('subjects/create', 'Subjects::create', $auth127);
    $routes->post('subjects/store', 'Subjects::store', $auth127);
    $routes->get('subjects/edit/(:num)', 'Subjects::edit/$1', $auth127);
    $routes->post('subjects/update/(:num)', 'Subjects::update/$1', $auth127);
    $routes->post('subjects/delete/(:num)', 'Subjects::delete/$1', $auth127);

    $routes->get('holidays', 'Holidays::index', $auth127);
    $routes->get('holidays/create', 'Holidays::create', $auth127);
    $routes->post('holidays/store', 'Holidays::store', $auth127);
    $routes->get('holidays/edit/(:num)', 'Holidays::edit/$1', $auth127);
    $routes->post('holidays/update/(:num)', 'Holidays::update/$1', $auth127);
    $routes->post('holidays/delete/(:num)', 'Holidays::delete/$1', $auth127);
    $routes->post('holidays/bulk-delete', 'Holidays::bulkDelete', $auth127);
    $routes->post('holidays/sync', 'Holidays::sync', $auth127);

    $routes->get('teachingassignments', 'TeachingAssignments::index', $auth127);
    $routes->get('teachingassignments/create', 'TeachingAssignments::create', $auth127);
    $routes->get('teachingassignments/get-existing', 'TeachingAssignments::getExistingAssignments', $auth127);
    $routes->post('teachingassignments/store', 'TeachingAssignments::store', $auth127);
    $routes->get('teachingassignments/edit/(:num)', 'TeachingAssignments::edit/$1', $auth127);
    $routes->post('teachingassignments/update/(:num)', 'TeachingAssignments::update/$1', $auth127);
    $routes->post('teachingassignments/delete/(:num)', 'TeachingAssignments::delete/$1', $auth127);
    $routes->post('teachingassignments/bulk-delete', 'TeachingAssignments::bulkDelete', $auth127);

    // 5.8 Administrasi Guru (Kurikulum Merdeka)
    $routes->group('administrasi-guru', $auth123, function ($routes) use ($auth123, $auth12, $auth1) {
        $routes->get('/', 'AdministrasiGuru::index');
        $routes->get('monitoring', 'AdministrasiGuru::monitoring', $auth12);
        $routes->get('mapping', 'AdministrasiGuru::mapping', $auth12);
        $routes->post('mapping/update', 'AdministrasiGuru::updateMapping', $auth1);
        
        // CP Master CRUD
        $routes->get('cp-master', 'AdministrasiGuru::cpMasterIndex', $auth12);
        $routes->post('cp-master/store', 'AdministrasiGuru::cpMasterStore', $auth1);
        $routes->post('cp-master/delete/(:num)', 'AdministrasiGuru::cpMasterDelete/$1', $auth1);

        $routes->get('cp', 'AdministrasiGuru::cp');
        $routes->get('tp', 'AdministrasiGuru::tp');
        $routes->post('tp/store', 'AdministrasiGuru::tpStore');
        $routes->post('tp/delete/(:num)', 'AdministrasiGuru::tpDelete/$1');
        $routes->get('atp', 'AdministrasiGuru::atp');
        $routes->post('atp/store', 'AdministrasiGuru::atpStore');
        $routes->post('atp/delete/(:num)', 'AdministrasiGuru::atpDelete/$1');
        $routes->post('atp/delete-tp/(:num)', 'AdministrasiGuru::atpDeleteTp/$1');
        $routes->post('atp/copy-from-source', 'AdministrasiGuru::atpCopyFromSource');
        $routes->get('atp/print/(:num)/(:num)', 'AdministrasiGuru::atpPrint/$1/$2');
        $routes->get('prota-prosem', 'AdministrasiGuru::protaProsem');
        $routes->get('prota/print/(:num)/(:num)', 'AdministrasiGuru::protaPrint/$1/$2');
        $routes->get('prosem/input/(:num)/(:num)/(:num)', 'AdministrasiGuru::prosemInput/$1/$2/$3');
        $routes->get('prosem/print/(:num)/(:num)/(:num)', 'AdministrasiGuru::prosemPrint/$1/$2/$3');
        $routes->post('prosem/save', 'AdministrasiGuru::prosemSave');
        $routes->get('modul-ajar', 'AdministrasiGuru::modulAjar');
        $routes->post('modul-ajar/saveApiKey', 'AdministrasiGuru::saveApiKey');
        $routes->post('modul-ajar/generate', 'AdministrasiGuru::generateModulAjar');
        $routes->post('modul-ajar/get-prompt', 'AdministrasiGuru::getModulPrompt');
        $routes->post('modul-ajar/save-manual', 'AdministrasiGuru::saveManualModul');
        $routes->get('modul-ajar/create/(:num)/(:num)', 'AdministrasiGuru::createModulAjar/$1/$2');
        $routes->post('modul-ajar/save', 'AdministrasiGuru::saveModulAjar');
        $routes->post('modul-ajar/upload-pdf', 'AdministrasiGuru::uploadPdfModul');
        $routes->get('modul-ajar/pdf/(:num)', 'AdministrasiGuru::viewPdfModul/$1');
        $routes->get('modul-ajar/edit/(:num)/(:num)', 'AdministrasiGuru::editModulAjar/$1/$2');
        $routes->post('modul-ajar/update', 'AdministrasiGuru::updateModulAjar');
        $routes->get('modul-ajar/print/(:num)/(:num)', 'AdministrasiGuru::printModulAjar/$1/$2');
        $routes->post('modul-ajar/upload-signature', 'AdministrasiGuru::uploadSignature');
        $routes->get('modul-ajar/lkpd/(:num)/(:num)', 'AdministrasiGuru::lkpdIndex/$1/$2');
        $routes->post('modul-ajar/lkpd/generate', 'AdministrasiGuru::generateLkpd');
        $routes->post('modul-ajar/lkpd/prompt', 'AdministrasiGuru::getLkpdPrompt');
        $routes->post('modul-ajar/lkpd/upload-pdf', 'AdministrasiGuru::uploadLkpdPdf');
        $routes->get('modul-ajar/lkpd/pdf/(:num)/(:num)', 'AdministrasiGuru::viewLkpdPdf/$1/$2');
        $routes->post('modul-ajar/lkpd/save', 'AdministrasiGuru::saveLkpd');
        $routes->post('modul-ajar/lkpd/delete', 'AdministrasiGuru::deleteLkpd');
        $routes->get('modul-ajar/lkpd/print/(:num)/(:num)/(:num)', 'AdministrasiGuru::printLkpd/$1/$2/$3');
        $routes->post('modul-ajar/delete/(:num)/(:num)/(:num)', 'AdministrasiGuru::deleteModulAjar/$1/$2/$3');
        $routes->post('modul-ajar/copy', 'AdministrasiGuru::copyModulAjar');

        // KKTP (Kriteria Ketercapaian Tujuan Pembelajaran)
        $routes->get('kktp', 'AdministrasiGuru::kktp');
        $routes->post('kktp/store', 'AdministrasiGuru::kktpStore');
        $routes->post('kktp/delete/(:num)', 'AdministrasiGuru::kktpDelete/$1');
        $routes->get('kktp/print/(:num)/(:num)', 'AdministrasiGuru::kktpPrint/$1/$2');

        // Pembuatan Soal AI
        $routes->get('soal-ai', 'AdministrasiGuru::soalAi');
        $routes->post('soal-ai/generate', 'AdministrasiGuru::generateSoalAi');
        $routes->post('soal-ai/get-prompt', 'AdministrasiGuru::getSoalPrompt');
        $routes->post('soal-ai/save-to-bank', 'AdministrasiGuru::saveSoalToBank');
    });

    // 5.9 Kokurikuler (Kurikulum Merdeka) - Admin, Kepsek & Guru Kelas
    $routes->group('kokurikuler', $auth123, function ($routes) {
        // Perencanaan (Tahap 1)
        $routes->get('/', 'Kokurikuler::index');
        $routes->get('create', 'Kokurikuler::create');
        $routes->post('store', 'Kokurikuler::store');
        $routes->get('edit/(:num)', 'Kokurikuler::edit/$1');
        $routes->post('update/(:num)', 'Kokurikuler::update/$1');
        $routes->post('split-levels/(:num)', 'Kokurikuler::splitLevels/$1');
        $routes->post('generate-ai/(:num)', 'Kokurikuler::generateAI/$1');
        $routes->get('view/(:num)', 'Kokurikuler::view/$1');
        $routes->get('export-pdf/(:num)', 'Kokurikuler::exportPDF/$1');
        $routes->post('delete/(:num)', 'Kokurikuler::delete/$1');
        $routes->get('get-atp/(:num)', 'Kokurikuler::getATPBySubject/$1');
        $routes->match(['get', 'post'], 'recommend-ai', 'Kokurikuler::recommendAI');
        
        // Template & Activation
        $routes->get('use-template/(:num)', 'Kokurikuler::useTemplate/$1');
        $routes->get('activate-old-plan/(:num)', 'Kokurikuler::activateOldPlan/$1');
        $routes->get('get-available-templates', 'Kokurikuler::getAvailableTemplates');
        
        // Pelaksanaan (Tahap 2) - Coming Soon
        $routes->get('pelaksanaan', 'Kokurikuler::pelaksanaan');
        $routes->get('pelaksanaan/detail/(:num)', 'Kokurikuler::pelaksanaanDetail/$1');
        $routes->post('pelaksanaan/save', 'Kokurikuler::savePelaksanaan');
        $routes->get('pelaksanaan/file/(.+)', 'Kokurikuler::serveFile/$1');
        
        // Penilaian/Asesmen (Tahap 3) - Coming Soon
        $routes->get('penilaian', 'Kokurikuler::penilaian');
        $routes->get('penilaian/detail/(:num)', 'Kokurikuler::penilaianDetail/$1');
        $routes->get('penilaian/form/(:num)/(:num)', 'Kokurikuler::penilaianForm/$1/$2');
        $routes->post('penilaian/save', 'Kokurikuler::savePenilaian');
        
        // Batch Penilaian (NEW - for single-page batch assessment)
        $routes->get('penilaian/test-ajax', 'Kokurikuler::testAjax');
        $routes->get('penilaian/get-rubrik/(:num)', 'Kokurikuler::getRubrik/$1');
        $routes->get('penilaian/get-students-penilaian/(:num)/(:num)', 'Kokurikuler::getStudentsPenilaian/$1/$2');
        $routes->post('penilaian/save-batch', 'Kokurikuler::saveBatchPenilaian');
        $routes->get('penilaian/deskripsi/(:num)', 'Kokurikuler::penilaianDeskripsi/$1');
        $routes->get('penilaian/cetak/(:num)', 'Kokurikuler::penilaianCetak/$1');
        
        // Manual Regenerate Rubrik (Fix for missing sub_dimensi)
        $routes->get('regenerate-rubrik/(:num)', 'Kokurikuler::regenerateRubrik/$1');
        
        // Pelaporan (Tahap 4)
        $routes->get('pelaporan', 'Kokurikuler::pelaporan');
        $routes->post('pelaporan/save-laporan', 'Kokurikuler::saveLaporan');
        $routes->get('pelaporan/cetak', 'Kokurikuler::pelaporanCetak');
    });

    // 5.5 Integrasi Dapodik (Admin & Principal)
    $routes->get('dapodik', 'Dapodik::index', $auth127);
    $routes->post('dapodik/testConnection', 'Dapodik::testConnection', $auth127);
    $routes->get('dapodik/fetchStudents', 'Dapodik::fetchStudents', $auth127);
    $routes->get('dapodik/fetchTeachers', 'Dapodik::fetchTeachers', $auth127);
    $routes->post('dapodik/syncStudents', 'Dapodik::syncStudents', $auth127);
    $routes->post('dapodik/syncTeachers', 'Dapodik::syncTeachers', $auth127);

    // 5.6 Tata Usaha & Persuratan (Admin, Kepsek, Staf)
    $routes->get('tata-usaha/cetak-daftar-hadir', 'TataUsaha::cetakDaftarHadir', $auth127);
    $routes->post('tata-usaha/cetak-daftar-hadir/generate', 'TataUsaha::generatePDF', $auth127);

    // KOP & Penomoran Surat Settings
    $routes->get('settings/kop-surat', 'SettingsController::kopSurat', $auth127);
    $routes->post('settings/kop-surat/upload', 'SettingsController::uploadKopSurat', $auth127);
    $routes->post('settings/nomor-surat/save', 'SettingsController::saveNomorSurat', $auth127);

    // Tanda Tangan KS & Cap Sekolah
    $routes->post('settings/signature/upload', 'SettingsController::uploadSignature', $auth127);
    $routes->post('settings/seal/upload', 'SettingsController::uploadSeal', $auth127);
    $routes->post('settings/signature-prefs/save', 'SettingsController::saveSignaturePrefs', $auth127);

    // Integrasi Pembayaran (Admin Only - Khusus Swasta)
    $routes->get('settings/payment', 'SettingsController::payment', ['filter' => 'privateschool']);
    $routes->post('settings/payment/save', 'SettingsController::savePayment', ['filter' => 'privateschool']);
    $routes->post('settings/payment/test', 'SettingsController::testPayment', ['filter' => 'privateschool']);
    $routes->post('settings/payment/test-wa', 'SettingsController::testWaSend', ['filter' => 'privateschool']);

    // Cache CBT Settings (Admin Only)
    $routes->get('settings/session', 'SessionSettings::index', $auth1);
    $routes->post('settings/session/update', 'SessionSettings::update', $auth1);
    $routes->post('settings/session/flush', 'SessionSettings::flushCache', $auth1);

    // Surat Masuk
    $routes->get('surat-masuk', 'SuratMasuk::index', $auth127);
    $routes->get('surat-masuk/create', 'SuratMasuk::create', $auth127);
    $routes->post('surat-masuk/store', 'SuratMasuk::store', $auth127);
    $routes->get('surat-masuk/detail/(:num)', 'SuratMasuk::detail/$1', $auth127);
    $routes->get('surat-masuk/edit/(:num)', 'SuratMasuk::edit/$1', $auth127);
    $routes->post('surat-masuk/update/(:num)', 'SuratMasuk::update/$1', $auth127);
    $routes->post('surat-masuk/delete/(:num)', 'SuratMasuk::delete/$1', $auth127);
    $routes->get('surat-masuk/scan/(:num)', 'SuratMasuk::viewScan/$1', $auth127);

    // Surat Keluar
    $routes->get('surat-keluar', 'SuratKeluar::index', $auth127);
    $routes->get('surat-keluar/registrasi/(surat|sk)', 'SuratKeluar::registrationForm/$1', $auth127);
    $routes->post('surat-keluar/registrasi/(surat|sk)', 'SuratKeluar::registerNumber/$1', $auth127);
    $routes->post('surat-keluar/registrasi/(:num)/(terbit|batal|cabut|arsip)', 'SuratKeluar::changeRegistration/$1/$2', $auth127);
    $routes->get('surat-keluar/register-sk/(xlsx|pdf)', 'SuratKeluar::exportDecisions/$1', $auth127);
    $routes->get('surat-keluar/create', 'SuratKeluar::create', $auth127);
    $routes->post('surat-keluar/store', 'SuratKeluar::store', $auth127);
    $routes->get('surat-keluar/edit/(:num)', 'SuratKeluar::edit/$1', $auth127);
    $routes->post('surat-keluar/update/(:num)', 'SuratKeluar::update/$1', $auth127);
    $routes->get('surat-keluar/duplicate/(:num)', 'SuratKeluar::duplicate/$1', $auth127);
    $routes->get('surat-keluar/detail/(:num)', 'SuratKeluar::detail/$1', $auth127);
    $routes->get('surat-keluar/download-pdf/(:num)', 'SuratKeluar::downloadPdf/$1', $auth127);
    $routes->get('surat-keluar/download/(:num)', 'SuratKeluar::downloadPdf/$1', $auth127);
    $routes->post('surat-keluar/revoke/(:num)', 'SuratKeluar::revoke/$1', $auth127);
    $routes->get('surat-keluar/search-siswa', 'SuratKeluar::searchSiswa', $auth127);
    $routes->get('surat-keluar/search-guru', 'SuratKeluar::searchGuru', $auth127);
    $routes->get('surat-keluar/create-eksternal', 'SuratKeluar::createEksternal', $auth127);
    $routes->post('surat-keluar/store-eksternal', 'SuratKeluar::storeEksternal', $auth127);
    $routes->get('surat-keluar/view-pdf/(:num)', 'SuratKeluar::viewPdf/$1', $auth127);

    // Template Surat Keluar
    $routes->get('surat-keluar/template/list', 'SuratKeluarTemplate::getTemplates', $auth127);
    $routes->post('surat-keluar/template/save', 'SuratKeluarTemplate::saveAsTemplate', $auth127);
    $routes->post('surat-keluar/template/delete/(:num)', 'SuratKeluarTemplate::deleteTemplate/$1', $auth127);

    // Agenda Surat
    $routes->get('agenda-surat', 'AgendaSurat::index', $auth127);
    $routes->get('agenda-surat/export', 'AgendaSurat::exportExcel', $auth127);

    // Buku Tamu Admin
    $routes->get('buku-tamu', 'BukuTamuAdmin::index', $auth127);
    $routes->get('buku-tamu/export-pdf', 'BukuTamuAdmin::exportPdf', $auth127);
    $routes->get('buku-tamu/export-excel', 'BukuTamuAdmin::exportExcel', $auth127);
    $routes->post('buku-tamu/delete/(:num)', 'BukuTamuAdmin::delete/$1', $auth127);
    $routes->get('buku-tamu/print-qr', 'BukuTamuAdmin::printQr', $auth127);

    // 6. Akademik & CBT (Admin, Principal, Guru)
    $routes->get('attendance', 'Attendance::index', $auth123);
    $routes->get('attendance/view', 'Attendance::view', $auth123);
    $routes->post('attendance/save', 'Attendance::save', $auth123);
    $routes->get('attendance/pdf', 'Attendance::pdf', $auth123);
    $routes->get('attendance/excel', 'Attendance::excel', $auth123);
    $routes->get('attendance/rekap', 'Attendance::rekap', $auth123);
    $routes->get('attendance/rekapPdf', 'Attendance::rekapPdf', $auth123);
    $routes->get('attendance/rekapExcel', 'Attendance::rekapExcel', $auth123);
    $routes->get('attendance/week', 'Attendance::week', $auth123);
    $routes->get('attendance/daily', 'Attendance::daily', $auth123);
    $routes->get('attendance/report/semester', 'Attendance::reportSemester', $auth123);
    $routes->get('attendance/report/year', 'Attendance::reportYear', $auth123);

    $routes->get('agendas', 'Agendas::index', $auth123);
    $routes->get('agendas/(:num)/(:num)', 'Agendas::index/$1/$2', $auth123);
    $routes->get('agendas/date/(:segment)', 'Agendas::byDate/$1', $auth123);
    $routes->get('agendas/create', 'Agendas::create', $auth123);
    $routes->post('agendas/store', 'Agendas::store', $auth123);
    $routes->get('agendas/(:num)', 'Agendas::show/$1', $auth123);
    $routes->get('agendas/(:num)/edit', 'Agendas::edit/$1', $auth123);
    $routes->post('agendas/(:num)/update', 'Agendas::update/$1', $auth123);
    $routes->post('agendas/(:num)/delete', 'Agendas::delete/$1', $auth123);

    // Teaching Journal (Jurnal Mengajar) - Admin, Principal, Teacher
    $routes->get('teaching-journal', 'TeachingJournalController::index', $auth123);
    $routes->get('teaching-journal/monitoring', 'TeachingJournalController::monitoring', $auth123);
    $routes->get('teaching-journal/monitoring-detail', 'TeachingJournalController::monitoringDetail', $auth123);
    $routes->get('teaching-journal/monitoring-print', 'TeachingJournalController::monitoringPrint', $auth123);
    $routes->get('teaching-journal/monitoring-pdf', 'TeachingJournalController::monitoringPdf', $auth123);
    $routes->get('teaching-journal/add', 'TeachingJournalController::add', $auth123);
    $routes->get('teaching-journal/edit/(:num)', 'TeachingJournalController::edit/$1', $auth123);
    $routes->post('teaching-journal/store', 'TeachingJournalController::store', $auth123);
    $routes->post('teaching-journal/delete/(:num)', 'TeachingJournalController::delete/$1', $auth123);
    $routes->get('teaching-journal/get-atps', 'TeachingJournalController::getAtps', $auth123);
    $routes->get('teaching-journal/get-moduls', 'TeachingJournalController::getModuls', $auth123);
    $routes->get('teaching-journal/get-modul-meetings', 'TeachingJournalController::getModulMeetings', $auth123);
    $routes->get('teaching-journal/generate-elearning-draft', 'TeachingJournalController::generateElearningDraft', $auth123);
    $routes->post('teaching-journal/deploy-elearning', 'TeachingJournalController::deployElearningPackage', $auth123);
    $routes->get('teaching-journal/get-class-attendance', 'TeachingJournalController::getClassAttendance', $auth123);
    $routes->post('teaching-journal/save-quick-attendance', 'TeachingJournalController::saveQuickAttendance', $auth123);
    $routes->get('teaching-journal/get-reflection-suggestions', 'TeachingJournalController::getReflectionSuggestions', $auth123);
    $routes->get('teaching-journal/recap', 'TeachingJournalController::recap', $auth123);

    // School Schedule (Jadwal Pelajaran)
    $routes->get('schedules', 'ScheduleController::index', $auth1237);
    $routes->get('schedules/manage/(:num)', 'ScheduleController::manage/$1', $auth1237);
    $routes->post('schedules/store', 'ScheduleController::store', ['filter' => 'auth:1,3,7']);
    $routes->post('schedules/store-bulk', 'ScheduleController::storeBulk', ['filter' => 'auth:1,3,7']);
    $routes->post('schedules/delete/(:num)', 'ScheduleController::delete/$1', ['filter' => 'auth:1,3,7']);

    $routes->get('announcements', 'Announcement::index', $auth123);
    $routes->get('announcements/create', 'Announcement::create', $auth123);
    $routes->post('announcements/store', 'Announcement::store', $auth123);
    $routes->get('announcements/edit/(:num)', 'Announcement::edit/$1', $auth123);
    $routes->post('announcements/update/(:num)', 'Announcement::update/$1', $auth123);
    $routes->post('announcements/delete/(:num)', 'Announcement::delete/$1', $auth123);

    // Monitoring Input Nilai Guru (Khusus Admin & Kepala Sekolah)
    $routes->get('grades/monitoring', 'GradeMonitoringController::index', $auth12);

    $routes->get('grades', 'GradesManageController::index', $auth123);
    $routes->get('grades/rekap', 'GradesManageController::rekap', $auth123);
    $routes->get('reports', 'GradesManageController::rekap', $auth123);
    $routes->get('grades/rekap/cetak', 'GradesManageController::rekapCetak', $auth123);
    $routes->get('grades/rekap/excel', 'GradesManageController::rekapExcel', $auth123);
    $routes->get('grades/select-teacher', 'GradesManageController::selectTeacher', $auth123);
    $routes->get('grades/show', 'GradesManageController::show', $auth123);
    $routes->get('grades/show/(:num)/(:num)', 'GradesManageController::show/$1/$2', $auth123);
    $routes->get('grades/show/(:num)/(:num)/(:num)', 'GradesManageController::show/$1/$2/$3', $auth123);
    $routes->get('grades/pdf/(:num)/(:num)', 'GradesManageController::pdf/$1/$2', $auth123);
    $routes->get('grades/select-class-subject', 'GradesManageController::selectClassSubject', $auth123);
    $routes->get('grades/select-subject/(:num)', 'GradesManageController::selectSubject/$1', $auth123);
    $routes->get('grades/teacher-info/(:num)', 'GradesManageController::getTeacherInfo/$1', $auth123);
    $routes->get('grades/(:num)/(:num)/(:num)/pdf', 'GradesManageController::pdf/$1/$2/$3', $auth123);
    $routes->get('grades/(:num)/(:num)/(:num)/excel', 'GradesManageController::excel/$1/$2/$3', $auth123);
    $routes->get('grades/tracking', 'GradesManageController::studentTracking', $auth123);
    $routes->get('grades/tracking/pdf', 'GradesManageController::studentTrackingPdf', $auth123);
    $routes->get('grades/tracking/excel', 'GradesManageController::studentTrackingExcel', $auth123);
    $routes->get('grades/search-student', 'GradesManageController::searchStudent', $auth123);
    $routes->get('snbp', 'SnbpController::index', $auth123);
    $routes->get('snbp/export-excel', 'SnbpController::exportExcel', $auth123);

    $routes->get('assessments', 'Assessment::index', $auth123);
    $routes->get('assessments/input/(:num)/(:num)/(:alpha)', 'Assessment::input/$1/$2/$3', $auth123);
    $routes->post('assessments/store', 'Assessment::store', $auth123);
    $routes->get('assessments/formatifList/(:num)/(:num)', 'Assessment::formatifList/$1/$2', $auth123);
    $routes->get('assessments/sumatifList/(:num)/(:num)', 'Assessment::sumatifList/$1/$2', $auth123);
    $routes->get('assessments/finalList/(:num)/(:num)', 'Assessment::finalList/$1/$2', $auth123);
    $routes->get('assessments/ptsList/(:num)/(:num)', 'Assessment::ptsList/$1/$2', $auth123);
    $routes->get('assessments/viewScores/formatif/(:num)/(:alpha)', 'Assessment::viewScores/formatif/$1/$2', $auth123);
    $routes->get('assessments/viewScores/sumatif/(:num)/(:num)/(:alpha)', 'Assessment::viewScores/sumatif/$1/$2/$3', $auth123);
    $routes->get('assessments/viewScores/final/(:num)', 'Assessment::viewScores/final/$1', $auth123);
    $routes->get('assessments/viewScores/pts/(:num)/(:num)', 'Assessment::viewScores/pts/$1/$2', $auth123);

    // ── Modul Rapor PTS (Admin & Wali Kelas) ─────────────────────────
    $routes->get('rapor', 'Rapor::index', $auth13);
    $routes->post('rapor/save-config', 'Rapor::saveConfig', $auth13);
    $routes->get('rapor/pts/(:num)/(:num)', 'Rapor::cetakPts/$1/$2', $auth13);
    $routes->get('rapor/akhir/(:num)/(:num)', 'Rapor::cetakAkhir/$1/$2', $auth13);

    // ── Modul Rapor Semester (Admin, Kepsek, & Wali Kelas) ─────────────
    $routes->get('rapor-semester', 'RaporSemester::index', $auth123);
    $routes->get('rapor-semester/kelas/(:num)', 'RaporSemester::kelasDetail/$1', $auth123);
    $routes->post('rapor-semester/save-note', 'RaporSemester::saveNote', $auth123);
    $routes->post('rapor-semester/save-notes-bulk', 'RaporSemester::saveNotesBulk', $auth123);
    $routes->post('rapor-semester/save-ekskul', 'RaporSemester::saveEkskul', $auth123);
    $routes->post('rapor-semester/save-ekskul-bulk', 'RaporSemester::saveEkskulBulk', $auth123);
    $routes->post('rapor-semester/delete-ekskul', 'RaporSemester::deleteEkskul', $auth123);
    $routes->post('rapor-semester/save-config', 'RaporSemester::saveConfig', $auth123);
    $routes->post('rapor-semester/toggle-publish', 'RaporSemester::togglePublish', $auth123);
    $routes->post('rapor-semester/upload-signature', 'RaporSemester::uploadSignature', $auth123);
    $routes->post('rapor-semester/upload-regional-logo', 'RaporSemester::uploadRegionalLogo', $auth123);
    $routes->get('rapor-semester/print/(:num)/(:num)', 'RaporSemester::cetakKelas/$1/$2', $auth123);
    $routes->get('rapor-semester/print-student/(:num)/(:num)/(:num)', 'RaporSemester::cetakSiswa/$1/$2/$3', $auth123);
    $routes->get('rapor-semester/print-kelengkapan/(:num)', 'RaporSemester::cetakAwal/$1', $auth123);
    $routes->get('rapor-semester/print-kelengkapan-student/(:num)/(:num)', 'RaporSemester::cetakAwalSiswa/$1/$2', $auth123);
    $routes->get('rapor-semester/print-awal/(:num)', 'RaporSemester::cetakAwal/$1', $auth123);
    $routes->get('rapor-semester/print-awal-student/(:num)/(:num)', 'RaporSemester::cetakAwalSiswa/$1/$2', $auth123);
    $routes->get('rapor-semester/print-mutasi/(:num)', 'RaporSemester::cetakMutasi/$1', $auth123);
    $routes->get('rapor-semester/print-mutasi-student/(:num)/(:num)', 'RaporSemester::cetakMutasiSiswa/$1/$2', $auth123);
    $routes->get('assessments/edit/(:num)/(:segment)', 'Assessment::edit/$1/$2', $auth123);
    $routes->post('assessments/update/(:num)/(:segment)', 'Assessment::update/$1/$2', $auth123);
    $routes->post('assessments/deleteOne/(:num)/(:segment)', 'Assessment::deleteOne/$1/$2', $auth123);
    $routes->post('assessments/deleteSelected/(:segment)', 'Assessment::deleteSelected/$1', $auth123);
    $routes->post('assessments/deleteBatch/formatif/(:num)/(:alpha)', 'Assessment::deleteBatch/formatif/$1/$2', $auth123);
    $routes->post('assessments/deleteBatch/sumatif/(:num)/(:num)/(:segment)', 'Assessment::deleteBatch/sumatif/$1/$2/$3', $auth123);
    $routes->post('assessments/deleteBatch/final/(:num)/(:num)', 'Assessment::deleteBatch/final/$1/$2', $auth123);
    $routes->post('assessments/deleteBatch/pts/(:num)/(:num)', 'Assessment::deleteBatch/pts/$1/$2', $auth123);
    $routes->post('assessments/moveSumatifMethod/(:num)/(:num)', 'Assessment::moveSumatifMethod/$1/$2', $auth123);

    // ─── Kirim Tugas ───
    $routes->get('tugas', 'Tugas::index', $auth123);
    $routes->get('tugas/create', 'Tugas::create', $auth123);
    $routes->post('tugas/store', 'Tugas::store', $auth123);
    $routes->get('tugas/subjects-by-class', 'Tugas::getSubjectsByClass', $auth123);
    $routes->get('tugas/(:num)', 'Tugas::show/$1', $auth123);
    $routes->get('tugas/edit/(:num)', 'Tugas::edit/$1', $auth123);
    $routes->post('tugas/update/(:num)', 'Tugas::update/$1', $auth123);
    $routes->post('tugas/delete/(:num)', 'Tugas::delete/$1', $auth123);
    $routes->post('tugas/(:num)/nilai/(:num)', 'Tugas::nilai/$1/$2', $auth123);
    $routes->post('tugas/(:num)/kirim-ke-buku-nilai', 'Tugas::kirimKeBukuNilai/$1', $auth123);
    $routes->post('tugas/upload-image', 'Tugas::uploadImage', $auth123);

    // Nilai Erapor (prerogratif guru) — Admin, Kepsek, Guru
    $routes->get('erapor', 'Erapor::index', $auth123);
    $routes->get('erapor/subjects', 'Erapor::subjectList', $auth123);
    $routes->get('erapor/subjects/(:num)', 'Erapor::subjectList/$1', $auth123);
    $routes->get('erapor/input/(:num)/(:num)/(:num)', 'Erapor::input/$1/$2/$3', $auth123);
    $routes->post('erapor/save', 'Erapor::save', $auth123);
    $routes->post('erapor/save-tp-settings', 'Erapor::saveTpSettings', $auth123);
    $routes->post('erapor/generate-desc', 'Erapor::generateDesc', $auth123);
    $routes->post('erapor/polish-desc', 'Erapor::polishStudentDesc', $auth123);

    // Wizard Import Leger — Admin (1) & Guru (3)
    $routes->get('erapor/import',         'Erapor::importForm',    ['filter' => 'auth:1,3']);
    $routes->post('erapor/import-parse',   'Erapor::importParse',   ['filter' => 'auth:1,3']);
    $routes->post('erapor/import-preview', 'Erapor::importPreview', ['filter' => 'auth:1,3']);
    $routes->post('erapor/import-confirm', 'Erapor::importConfirm', ['filter' => 'auth:1,3']);

    // Leger View & Print Nilai Kelas — Admin, Kepsek, Guru
    $routes->get('erapor/leger',                     'Erapor::legerIndex',      $auth123);
    $routes->post('erapor/save-leger-archive',       'Erapor::saveLegerArchive', ['filter' => 'auth:1']);
    $routes->get('erapor/leger/(:num)/(:num)',       'Erapor::legerView/$1/$2',  $auth123);
    $routes->get('erapor/leger/(:num)',              'Erapor::legerView/$1/1',   $auth123);
    $routes->get('erapor/print-leger/(:num)/(:num)', 'Erapor::printLeger/$1/$2', $auth123);
    $routes->get('erapor/print-leger/(:num)',        'Erapor::printLeger/$1/1',  $auth123);

    $routes->get('materials', 'Materials::subjectList', $auth123);
    $routes->get('materials/(:num)', 'Materials::index/$1', $auth123);
    $routes->get('materials/index/(:num)', 'Materials::index/$1', $auth123);
    $routes->get('materials/create/(:num)', 'Materials::create/$1', $auth123);
    $routes->get('materials/get-modul-meetings', 'Materials::getModulMeetings', $auth123);
    $routes->get('materials/get-modul-draft', 'Materials::getModulDraft', $auth123);
    $routes->post('materials/store', 'Materials::store', $auth123);
    $routes->get('materials/edit/(:num)', 'Materials::edit/$1', $auth123);
    $routes->post('materials/update/(:num)', 'Materials::update/$1', $auth123);
    $routes->post('materials/delete/(:num)', 'Materials::delete/$1', $auth123);
    $routes->get('materials/publish/(:num)',  'Materials::publishPage/$1',  $auth123);
    $routes->post('materials/publish/(:num)', 'Materials::publishSave/$1',  $auth123);
    $routes->get('materials/use/(:num)',      'Materials::usePage/$1',      $auth123);
    $routes->post('materials/use',            'Materials::useSave',         $auth123);
    $routes->get('materials/progress/(:num)', 'Materials::progress/$1', $auth123);
    $routes->get('materials/progress-detail/(:num)', 'Materials::progressDetail/$1', $auth123);
    $routes->get('materials/show/(:num)',     'Materials::show/$1',        $auth123);
    $routes->post('materials/upload-image',   'Materials::uploadImage',    $auth123);
    $routes->post('materials/sync-atp/(:num)', 'Materials::syncFromAtp/$1', $auth123);
    $routes->post('materials/slide-delete/(:num)', 'Materials::slideDelete/$1', $auth123);
    $routes->post('materials/slide-reorder',   'Materials::slideReorder',      $auth123);
    $routes->post('materials/segment-slide-delete/(:num)', 'Materials::segmentSlideDelete/$1', $auth123);
    $routes->post('materials/segment-store/(:num)', 'Materials::segmentStore/$1', $auth123);
    $routes->post('materials/segment-update/(:num)', 'Materials::segmentUpdate/$1', $auth123);
    $routes->post('materials/segment-delete/(:num)', 'Materials::segmentDelete/$1', $auth123);
    $routes->post('materials/segment-reorder', 'Materials::segmentReorder', $auth123);

    $routes->get('student-notes', 'StudentNotes::index', $auth123);
    $routes->get('student-notes/show/(:num)', 'StudentNotes::show/$1', $auth123);
    $routes->get('student-notes/create/(:num)', 'StudentNotes::create/$1', $auth123);
    $routes->post('student-notes/store', 'StudentNotes::store', $auth123);
    $routes->get('student-notes/edit/(:num)', 'StudentNotes::edit/$1', $auth123);
    $routes->post('student-notes/update/(:num)', 'StudentNotes::update/$1', $auth123);
    $routes->post('student-notes/delete/(:num)', 'StudentNotes::delete/$1', $auth123);

    // Bimbingan Konseling (BK) Komprehensif (A-H)
    $routes->get('bk', 'BkModule::index', $auth1237);
    $routes->get('bk/dashboard', 'BkModule::index', $auth1237);
    $routes->get('bk/pemetaan', 'BkModule::pemetaan', $auth1237);
    $routes->get('bk/program', 'BkModule::program', $auth1237);
    $routes->post('bk/program/store', 'BkModule::storeProgram', $auth1237);
    $routes->post('bk/program/update/(:num)', 'BkModule::updateProgram/$1', $auth1237);
    $routes->post('bk/program/delete/(:num)', 'BkModule::deleteProgram/$1', $auth1237);
    $routes->post('bk/rpl/store', 'BkModule::storeRpl', $auth1237);
    $routes->post('bk/rpl/update/(:num)', 'BkModule::updateRpl/$1', $auth1237);
    $routes->post('bk/rpl/delete/(:num)', 'BkModule::deleteRpl/$1', $auth1237);
    $routes->get('bk/rpl/detail/(:num)', 'BkModule::detailRpl/$1', $auth1237);
    $routes->get('bk/layanan', 'BkModule::layanan', $auth1237);
    $routes->post('bk/layanan/store', 'BkModule::storeLayanan', $auth1237);
    $routes->post('bk/layanan/update/(:num)', 'BkModule::updateLayanan/$1', $auth1237);
    $routes->get('bk/layanan/detail/(:num)', 'BkModule::detailLayanan/$1', $auth1237);
    $routes->post('bk/layanan/delete/(:num)', 'BkModule::deleteLayanan/$1', $auth1237);
    $routes->get('bk/kasus', 'BkModule::kasus', $auth1237);
    $routes->post('bk/kasus/store', 'BkModule::storeKasus', $auth1237);
    $routes->post('bk/kasus/update/(:num)', 'BkModule::updateKasus/$1', $auth1237);
    $routes->post('bk/kasus/update-status/(:num)', 'BkModule::updateStatusKasus/$1', $auth1237);
    $routes->post('bk/kasus/add-action/(:num)', 'BkModule::addActionKasus/$1', $auth1237);
    $routes->post('bk/kasus/add-referral/(:num)', 'BkModule::addReferralKasus/$1', $auth1237);
    $routes->get('bk/kasus/detail/(:num)', 'BkModule::detailKasus/$1', $auth1237);
    $routes->post('bk/kasus/delete/(:num)', 'BkModule::deleteKasus/$1', $auth1237);
    $routes->get('bk/kolaborasi', 'BkModule::kolaborasi', $auth1237);
    $routes->get('bk/siswa', 'BkModule::siswaIndex', $auth1237);
    $routes->get('bk/siswa/(:num)', 'BkModule::siswaProfil/$1', $auth1237);
    $routes->get('bk/perencanaan-individual', 'BkModule::perencanaanIndividual', $auth1237);
    $routes->post('bk/perencanaan-individual/store', 'BkModule::storeIndividualPlan', $auth1237);
    $routes->post('bk/perencanaan-individual/update/(:num)', 'BkModule::updateIndividualPlan/$1', $auth1237);
    $routes->post('bk/perencanaan-individual/delete/(:num)', 'BkModule::deleteIndividualPlan/$1', $auth1237);
    $routes->post('bk/perencanaan-individual/progress/(:num)', 'BkModule::updateIndividualProgress/$1', $auth1237);
    $routes->get('bk/laporan', 'BkModule::laporan', $auth1237);
    $routes->get('bk/settings', 'BkModule::settings', $auth1);
    $routes->post('bk/settings/save', 'BkModule::saveCounselorAssignment', $auth1);
    $routes->get('bk/laporan/layanan',         'BkLaporan::filterLayanan',     $auth1237);
    $routes->post('bk/laporan/layanan/preview', 'BkLaporan::previewLayanan',   $auth1237);
    $routes->post('bk/laporan/layanan/pdf',    'BkLaporan::pdfLayanan',        $auth1237);
    $routes->get('bk/laporan/kasus',            'BkLaporan::filterKasus',      $auth1237);
    $routes->post('bk/laporan/kasus/preview',   'BkLaporan::previewKasus',     $auth1237);
    $routes->post('bk/laporan/kasus/pdf',       'BkLaporan::pdfKasus',         $auth1237);
    $routes->get('bk/laporan/eksekutif',        'BkLaporan::filterEksekutif',  ['filter' => 'auth:1,2,3']);
    $routes->post('bk/laporan/eksekutif/preview','BkLaporan::previewEksekutif',['filter' => 'auth:1,2,3']);
    $routes->post('bk/laporan/eksekutif/pdf',   'BkLaporan::pdfEksekutif',     ['filter' => 'auth:1,2,3']);

    // ==================== BK ASSESSMENT ENGINE ROUTES ====================
    // 1. Instrumen Asesmen
    $routes->get('bk/pemetaan/instrumen/create', 'BkAssessment::createInstrument', $auth1237);
    $routes->post('bk/pemetaan/instrumen/store', 'BkAssessment::storeInstrument', $auth1237);
    $routes->get('bk/pemetaan/instrumen/edit/(:num)', 'BkAssessment::editInstrument/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/update/(:num)', 'BkAssessment::updateInstrument/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/delete/(:num)', 'BkAssessment::deleteInstrument/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/publish/(:num)', 'BkAssessment::publishInstrument/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/unpublish/(:num)', 'BkAssessment::unpublishInstrument/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/duplicate/(:num)', 'BkAssessment::duplicateInstrument/$1', $auth1237);
    $routes->get('bk/pemetaan/instrumen/preview/(:num)', 'BkAssessment::previewInstrument/$1', $auth1237);
    
    // Skala
    $routes->post('bk/pemetaan/instrumen/scale/store', 'BkAssessment::storeScale', $auth1237);
    $routes->post('bk/pemetaan/instrumen/scale/delete/(:num)', 'BkAssessment::deleteScale/$1', $auth1237);
    
    // Interpretasi
    $routes->post('bk/pemetaan/instrumen/interp/store', 'BkAssessment::storeInterpretation', $auth1237);
    $routes->post('bk/pemetaan/instrumen/interp/delete/(:num)', 'BkAssessment::deleteInterpretation/$1', $auth1237);

    // Aspek / Domain
    $routes->post('bk/pemetaan/instrumen/domain/store', 'BkAssessment::storeDomain', $auth1237);
    $routes->post('bk/pemetaan/instrumen/domain/update/(:num)', 'BkAssessment::updateDomain/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/domain/delete/(:num)', 'BkAssessment::deleteDomain/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/domain/reorder', 'BkAssessment::reorderDomains', $auth1237);
    
    // Pertanyaan / Question
    $routes->post('bk/pemetaan/instrumen/question/store', 'BkAssessment::storeQuestion', $auth1237);
    $routes->post('bk/pemetaan/instrumen/question/update/(:num)', 'BkAssessment::updateQuestion/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/question/delete/(:num)', 'BkAssessment::deleteQuestion/$1', $auth1237);
    $routes->post('bk/pemetaan/instrumen/question/reorder', 'BkAssessment::reorderQuestions', $auth1237);
    $routes->post('bk/pemetaan/instrumen/question/duplicate/(:num)', 'BkAssessment::duplicateQuestion/$1', $auth1237);
    
    // 2. Penugasan
    $routes->get('bk/pemetaan/penugasan', 'BkAssessment::assignments', $auth1237);
    $routes->post('bk/pemetaan/penugasan/store', 'BkAssessment::storeAssignment', $auth1237);
    $routes->post('bk/pemetaan/penugasan/update/(:num)', 'BkAssessment::updateAssignment/$1', $auth1237);
    $routes->post('bk/pemetaan/penugasan/delete/(:num)', 'BkAssessment::deleteAssignment/$1', $auth1237);
    $routes->post('bk/pemetaan/penugasan/activate/(:num)', 'BkAssessment::activateAssignment/$1', $auth1237);
    $routes->post('bk/pemetaan/penugasan/close/(:num)', 'BkAssessment::closeAssignment/$1', $auth1237);
    $routes->get('bk/pemetaan/penugasan/progress/(:num)', 'BkAssessment::assignmentProgress/$1', $auth1237);
    
    // 3. Hasil & Peta
    $routes->get('bk/pemetaan/hasil/detail/(:num)', 'BkAssessment::studentResult/$1', $auth1237);
    $routes->post('bk/pemetaan/peta-kelas', 'BkAssessment::classMapDetail', $auth1237);

    // Legacy BK Routes
    $routes->get('counseling', 'Counseling::index', $auth123);
    $routes->get('counseling/create', 'Counseling::create', $auth123);
    $routes->post('counseling/store', 'Counseling::store', $auth123);
    $routes->get('counseling/show/(:num)', 'Counseling::show/$1', $auth123);
    $routes->get('counseling/edit/(:num)', 'Counseling::edit/$1', $auth123);
    $routes->post('counseling/update/(:num)', 'Counseling::update/$1', $auth123);
    $routes->post('counseling/delete/(:num)', 'Counseling::delete/$1', $auth123);

    // Janji Temu BK (Admin/Guru)
    $routes->get('counseling-appointment', 'CounselingAppointment::index', $auth123);
    $routes->post('counseling-appointment/updateStatus/(:num)', 'CounselingAppointment::updateStatus/$1', $auth123);
    $routes->post('counseling-appointment/delete/(:num)', 'CounselingAppointment::delete/$1', $auth123);

    // Surat Panggilan Orang Tua (Admin/Guru)
    $routes->get('counseling-summon', 'CounselingSummon::index', $auth123);
    $routes->get('counseling-summon/create', 'CounselingSummon::create', $auth123);
    $routes->post('counseling-summon/store', 'CounselingSummon::store', $auth123);
    $routes->post('counseling-summon/updateStatus/(:num)', 'CounselingSummon::updateStatus/$1', $auth123);
    $routes->post('counseling-summon/delete/(:num)', 'CounselingSummon::delete/$1', $auth123);
    $routes->get('counseling-summon/print-pdf/(:num)', 'CounselingSummon::printPdf/$1', $auth123);
    $routes->get('counseling-warning', 'BkWarning::index', $auth123);
    $routes->get('counseling-report', 'CounselingReport::index', $auth123);
    $routes->get('counseling-career', 'CounselingCareer::index', $auth123);
    $routes->get('counseling-career/show/(:num)', 'CounselingCareer::show/$1', $auth123);
    $routes->post('counseling-career/save-note/(:num)', 'CounselingCareer::saveNote/$1', $auth123);


    $routes->get('behaviors', 'Behaviors::index', $auth123);
    $routes->get('behaviors/create', 'Behaviors::create', $auth123);
    $routes->post('behaviors/store', 'Behaviors::store', $auth123);
    $routes->get('behaviors/edit/(:num)', 'Behaviors::edit/$1', $auth123);
    $routes->post('behaviors/update/(:num)', 'Behaviors::update/$1', $auth123);
    $routes->post('behaviors/delete/(:num)', 'Behaviors::delete/$1', $auth123);

    $routes->get('chat', 'Chat::index', $auth123);
    $routes->get('chat/room/(:num)', 'Chat::room/$1', $auth123);
    $routes->post('chat/send', 'Chat::send', $auth123);
    $routes->get('chat/fetch/(:num)', 'Chat::fetch/$1', $auth123);
    $routes->get('chat/mentions', 'Chat::mentions', $auth123);
    $routes->get('chat/clear-mentions/(:num)', 'Chat::clearMentions/$1', $auth123);

    // Staff Chat — grup chat internal (Admin, Kepsek, Guru, Staf)
    $routes->get('staff-chat', 'StaffChat::index', $auth1237);
    $routes->post('staff-chat/send', 'StaffChat::send', $auth1237);
    $routes->get('staff-chat/fetch/(:num)', 'StaffChat::fetch/$1', $auth1237);
    $routes->get('staff-chat/mentions', 'StaffChat::mentions', $auth1237);
    $routes->get('staff-chat/clear-mentions', 'StaffChat::clearMentions', $auth1237);

    $routes->get('cbt/banksoal', 'CbtBankSoal::index', $auth123);
    $routes->post('cbt/banksoal/storeAjax', 'CbtBankSoal::storeAjax', $auth123);
    $routes->post('cbt/banksoal/updateAjax', 'CbtBankSoal::updateAjax', $auth123);
    $routes->post('cbt/banksoal/addQuestionAjax', 'CbtBankSoal::addQuestionAjax', $auth123);
    $routes->post('cbt/banksoal/updateQuestionAjax', 'CbtBankSoal::updateQuestionAjax', $auth123);
    $routes->post('cbt/banksoal/updateQuestionType', 'CbtBankSoal::updateQuestionType', $auth123);
    $routes->post('cbt/banksoal/deleteQuestionAjax', 'CbtBankSoal::deleteQuestionAjax', $auth123);
    $routes->post('cbt/banksoal/bulkDeleteQuestionsAjax', 'CbtBankSoal::bulkDeleteQuestionsAjax', $auth123);
    $routes->post('cbt/banksoal/deleteAudio/(:num)/(:any)', 'CbtBankSoal::deleteAudio/$1/$2', $auth123);
    $routes->get('cbt/banksoal/backup/(:num)', 'CbtBankSoal::backup/$1', $auth123);
    $routes->post('cbt/banksoal/restore', 'CbtBankSoal::restore', $auth123);

    // CBT - Schedules & Attendance
    $routes->get('exam-schedule', 'ExamSchedule::index', $auth123);
    $routes->get('exam-schedule/create', 'ExamSchedule::create', $auth123);
    $routes->post('exam-schedule/store', 'ExamSchedule::store', $auth123);
    $routes->get('exam-schedule/edit/(:num)', 'ExamSchedule::edit/$1', $auth123);
    $routes->post('exam-schedule/update/(:num)', 'ExamSchedule::update/$1', $auth123);
    $routes->post('exam-schedule/delete/(:num)', 'ExamSchedule::delete/$1', $auth123);

    $routes->get('kartu-peserta', 'KartuPeserta::index', $auth123);
    $routes->get('cbt/kartu-peserta-lihat/(:num)', 'KartuPeserta::lihat/$1', $auth123);
    $routes->get('cbt/kartu-peserta/cetakMassal/(:num)/(:num)', 'KartuPeserta::cetakMassal/$1/$2', $auth123);
    $routes->get('cbt/kartu-peserta/pdf/(:any)/(:any)', 'KartuPeserta::cetakPdfMassal/$1/$2', $auth123);

    $routes->get('cbt/attendance', 'ExamAttendance::index', $auth123);
    $routes->get('cbt/attendance/printByClass/(:num)/(:num)', 'ExamAttendance::printByClass/$1/$2', $auth123);
    $routes->get('cbt/attendance/printPdf/(:num)/(:num)', 'ExamAttendance::printPdf/$1/$2', $auth123);
    $routes->get('cbt/banksoal/create', 'CbtBankSoal::create', $auth123);
    $routes->post('cbt/banksoal/create', 'CbtBankSoal::create', $auth123);
    $routes->get('cbt/banksoal/copy/(:num)', 'CbtBankSoal::copy/$1', $auth123);
    $routes->get('cbt/banksoal/detail/(:num)', 'CbtBankSoal::detail/$1', $auth123);
    $routes->get('cbt/banksoal/print/(:num)', 'CbtBankSoal::print/$1', $auth123);
    $routes->post('cbt/banksoal/delete/(:num)', 'CbtBankSoal::delete/$1', $auth123);
    $routes->get('cbt/banksoal/toggle/(:num)', 'CbtBankSoal::toggle/$1', $auth123);
    $routes->get('cbt/banksoal/tambah_soal/(:num)', 'CbtBankSoal::tambahSoal/$1', $auth123);
    $routes->post('cbt/banksoal/parseSoal', 'CbtBankSoal::parseSoal', $auth123);
    $routes->post('cbt/banksoal/saveParsedSoal/(:num)', 'CbtBankSoal::saveParsedSoal/$1', $auth123);
    $routes->post('cbt/banksoal/previewParsedSoal', 'CbtBankSoal::previewParsedSoal', $auth123);
    $routes->post('cbt/banksoal/uploadImage', 'CbtBankSoal::uploadImage', $auth123);
    $routes->post('cbt/banksoal/update_soal/(:num)/(:num)', 'CbtBankSoal::updateSoal/$1/$2', $auth123);
    $routes->get('cbt/banksoal/edit_soal/(:num)/(:num)', 'CbtBankSoal::edit_soal/$1/$2', $auth123);
    $routes->post('cbt/banksoal/bulkDelete', 'CbtBankSoal::bulkDelete', $auth123);

    $routes->get('cbt/examname', 'CbtExamName::index', $auth123);
    $routes->post('cbt/examname/store', 'CbtExamName::store', $auth123);
    $routes->post('cbt/examname/update/(:num)', 'CbtExamName::update/$1', $auth123);
    $routes->post('cbt/examname/delete/(:num)', 'CbtExamName::delete/$1', $auth123);

    $routes->get('cbt/teststatus', 'CbtTestStatus::index', $auth123);
    $routes->get('cbt/teststatus/create', 'CbtTestStatus::create', $auth123);
    $routes->post('cbt/teststatus/store', 'CbtTestStatus::store', $auth123);
    $routes->get('cbt/teststatus/edit/(:num)', 'CbtTestStatus::edit/$1', $auth123);
    $routes->post('cbt/teststatus/update/(:num)', 'CbtTestStatus::update/$1', $auth123);
    $routes->post('cbt/teststatus/delete/(:num)', 'CbtTestStatus::delete/$1', $auth123);
    $routes->get('cbt/teststatus/togglePause/(:num)', 'CbtTestStatus::togglePause/$1', $auth123);
    $routes->get('cbt/teststatus/toggleVisible/(:num)', 'CbtTestStatus::toggleVisible/$1', $auth123);
    $routes->get('cbt/teststatus/detail/(:num)', 'CbtTestStatus::detail/$1', $auth123);

    $routes->get('cbt/aktivitas', 'CbtAktivitas::aktivitasIndex', $auth123);
    $routes->get('cbt/aktivitas/detail/(:num)', 'CbtAktivitas::detail/$1', $auth123);
    $routes->get('cbt/aktivitas/pollStatus/(:num)', 'CbtAktivitas::pollStatus/$1', $auth123);
    $routes->get('cbt/aktivitas/detail_jawaban/(:num)', 'CbtAktivitas::detail_jawaban/$1', $auth123);
    $routes->post('cbt/aktivitas/forceFinish/(:num)', 'CbtAktivitas::forceFinish/$1', $auth123);
    $routes->post('cbt/aktivitas/forceFinishMassal/(:num)', 'CbtAktivitas::forceFinishMassal/$1', $auth123);
    $routes->post('cbt/aktivitas/addTime/(:num)', 'CbtAktivitas::addTime/$1', $auth123);
    $routes->post('cbt/aktivitas/resetSession/(:num)', 'CbtAktivitas::resetSession/$1', $auth123);
    $routes->post('cbt/aktivitas/resetLogin/(:num)', 'CbtAktivitas::resetLogin/$1', $auth123);
    $routes->post('cbt/aktivitas/resetMassal/(:num)', 'CbtAktivitas::resetMassal/$1', $auth123);
    $routes->get('cbt/aktivitas/belumTes/(:num)', 'CbtAktivitas::belumTes/$1', $auth123);
    $routes->get('cbt/aktivitas/unduhNilai/(:num)', 'CbtAktivitas::unduhNilai/$1', $auth123);
    $routes->get('cbt/aktivitas/exportNilai/(:num)', 'CbtAktivitas::exportNilai/$1', $auth123);
    $routes->get('cbt/aktivitas/analisis/(:num)', 'CbtAktivitas::analisisSoal/$1', $auth123);
    $routes->get('cbt/aktivitas/pemetaan-tp/(:num)', 'CbtAktivitas::pemetaanTp/$1', $auth123);
    $routes->post('cbt/aktivitas/pemetaan-tp/ai-match/(:num)', 'CbtAktivitas::aiMatchTp/$1', $auth123);
    $routes->post('cbt/aktivitas/pemetaan-tp/save/(:num)', 'CbtAktivitas::simpanPemetaanTp/$1', $auth123);
    $routes->get('cbt/aktivitas/analisis/download/(:num)', 'CbtAktivitas::analisisDownload/$1', $auth123);
    $routes->get('cbt/aktivitas/analisisjawaban/download/(:num)', 'CbtAktivitas::downloadAnalisis/$1', $auth123);
    $routes->get('cbt/aktivitas/laporan/(:num)', 'CbtAktivitas::laporanJawaban/$1', $auth123);
    $routes->get('cbt/aktivitas/laporan/pdf/(:num)/(:num)', 'CbtAktivitas::laporanJawabanPdf/$1', $auth123);
    $routes->post('cbt/aktivitas/laporan/nilaiEsai', 'CbtAktivitas::simpanNilaiEsai', $auth123);
    $routes->get('cbt/aktivitas/getSoalEsai/(:num)/(:num)', 'CbtAktivitas::getSoalEsai/$1/$2', $auth123);
    $routes->post('cbt/aktivitas/simpanNilaiEsaiDetail', 'CbtAktivitas::simpanNilaiEsaiDetail', $auth123);
    $routes->get('cbt/aktivitas/laporan_pdf/(:num)/(:num)', 'CbtAktivitas::laporanJawabPdf/$1/$2', $auth123);

    $routes->get('cbt/convertnilai', 'CbtConvertNilai::index', $auth123);
    $routes->post('cbt/convertnilai/preview', 'CbtConvertNilai::preview', $auth123);
    $routes->post('cbt/convertnilai/save', 'CbtConvertNilai::save', $auth123);

    // Impor nilai CBT apa adanya langsung ke PTS (tanpa konversi)
    $routes->get('cbt/pts-import', 'CbtConvertNilai::indexPtsImport', $auth123);
    $routes->post('cbt/pts-import/preview', 'CbtConvertNilai::previewPtsImport', $auth123);
    $routes->post('cbt/pts-import/save', 'CbtConvertNilai::savePtsImport', $auth123);

    // Import nilai dari CBT Mandiri (aplikasi CBT terpisah, via file JSON)
    $routes->post('cbt/import-mandiri/preview', 'CbtConvertNilai::importCbtMandiri', $auth123);
    $routes->post('cbt/import-mandiri/save', 'CbtConvertNilai::saveCbtMandiri', $auth123);
    $routes->get('cbt/import-mandiri/atp/(:num)', 'CbtConvertNilai::getAtpBySubject/$1', $auth123);

    // Stage F3C: CBT Reviewer Workflow & Verification Gate Interface (Admin, Principal, Teacher)
    $routes->get('cbt/review', 'CbtReview::index', $auth123);
    $routes->get('cbt/review/detail/(:segment)', 'CbtReview::detail/$1', $auth123);
    $routes->post('cbt/review/preview', 'CbtReview::preview', $auth123);
    $routes->post('cbt/review/apply', 'CbtReview::apply', $auth123);
    $routes->get('cbt/review/audit-trail', 'CbtReview::auditTrail', $auth123);

    // Iteration 2: Digital BAP (Berita Acara Pelaksanaan Ujian)
    $routes->get('cbt/bap', 'CbtBap::index', $auth123);
    $routes->get('cbt/bap/form/(:num)/(:any)', 'CbtBap::form/$1/$2', $auth123);
    $routes->post('cbt/bap/save-draft', 'CbtBap::saveDraft', $auth123);
    $routes->post('cbt/bap/submit', 'CbtBap::submit', $auth123);
    $routes->get('cbt/bap/view/(:num)', 'CbtBap::view/$1', $auth123);
    $routes->get('cbt/bap/discrepancies/(:num)', 'CbtBap::discrepancies/$1', $auth123);

    // Iteration 3: Assessment Finalization & Gradebook Integration Report
    $routes->get('cbt/report', 'CbtAssessmentReport::index', $auth123);
    $routes->get('cbt/report/detail/(:num)', 'CbtAssessmentReport::detail/$1', $auth123);
    $routes->post('cbt/report/publish', 'CbtAssessmentReport::publishSingle', $auth123);
    $routes->post('cbt/report/publish-batch', 'CbtAssessmentReport::publishBatch', $auth123);

    // ── Kuis Mandiri (Admin, Kepsek, Guru) ─────────────────────────────
    $routes->get('quiz',                     'Quiz::index',          $auth123);
    $routes->get('quiz/create',              'Quiz::create',         $auth123);
    $routes->get('quiz/bank-info/(:num)',     'Quiz::bankInfo/$1',    $auth123);
    $routes->post('quiz/store',              'Quiz::store',          $auth123);
    $routes->get('quiz/edit/(:num)',         'Quiz::edit/$1',        $auth123);
    $routes->post('quiz/update/(:num)',      'Quiz::update/$1',      $auth123);
    $routes->post('quiz/delete/(:num)',      'Quiz::delete/$1',      $auth123);
    $routes->get('quiz/results/(:num)',      'Quiz::results/$1',     $auth123);

    // 7. CMS (Admin & Kontributor & Principal)
    $routes->group('cms', $auth126, function ($routes) {
        $routes->get('sliders', 'Cms\Sliders::index');
        $routes->get('sliders/create', 'Cms\Sliders::create');
        $routes->post('sliders/store', 'Cms\Sliders::store');
        $routes->get('sliders/edit/(:num)', 'Cms\Sliders::edit/$1');
        $routes->post('sliders/update/(:num)', 'Cms\Sliders::update/$1');
        $routes->post('sliders/delete/(:num)', 'Cms\Sliders::delete/$1');

        $routes->get('links', 'Cms\Links::index');
        $routes->get('links/create', 'Cms\Links::create');
        $routes->post('links/store', 'Cms\Links::store');
        $routes->get('links/edit/(:num)', 'Cms\Links::edit/$1');
        $routes->post('links/update/(:num)', 'Cms\Links::update/$1');
        $routes->delete('links/delete/(:num)', 'Cms\Links::delete/$1');

        $routes->get('facilities', 'Cms\Facilities::index');
        $routes->get('facilities/create', 'Cms\Facilities::create');
        $routes->post('facilities/store', 'Cms\Facilities::store');
        $routes->get('facilities/edit/(:num)', 'Cms\Facilities::edit/$1');
        $routes->post('facilities/update/(:num)', 'Cms\Facilities::update/$1');
        $routes->post('facilities/delete/(:num)', 'Cms\Facilities::delete/$1');

        $routes->get('articles', 'Cms\Articles::index');
        $routes->get('articles/create', 'Cms\Articles::create');
        $routes->post('articles/store', 'Cms\Articles::store');
        $routes->get('articles/edit/(:num)', 'Cms\Articles::edit/$1');
        $routes->post('articles/update/(:num)', 'Cms\Articles::update/$1');
        $routes->post('articles/delete/(:num)', 'Cms\Articles::delete/$1');

        $routes->get('activities', 'Cms\Activities::index');
        $routes->get('activities/create', 'Cms\Activities::create');
        $routes->post('activities/store', 'Cms\Activities::store');
        $routes->get('activities/edit/(:num)', 'Cms\Activities::edit/$1');
        $routes->post('activities/update/(:num)', 'Cms\Activities::update/$1');
        $routes->post('activities/delete/(:num)', 'Cms\Activities::delete/$1');

        // Sambutan Kepala Sekolah
        $routes->get('sambutan', 'Cms\Sambutan::index');
        $routes->post('sambutan/update', 'Cms\Sambutan::update');
        $routes->post('sambutan/reset', 'Cms\Sambutan::reset');
    });

    $routes->get('changelogs', 'Changelogs::index');
    $routes->get('changelogs/create', 'Changelogs::create');
    $routes->get('changelogs/edit/(:num)', 'Changelogs::edit/$1');
    $routes->post('changelogs/save', 'Changelogs::save');
    $routes->post('changelogs/delete/(:num)', 'Changelogs::delete/$1');

    // ── Perpustakaan Digital (Admin, Guru Wali Kelas, Staf TU) ──────────────
    $auth137 = ['filter' => 'auth:1,3,7'];
    $routes->get('ebook', 'Ebook::index', $auth137);
    $routes->get('ebook/create', 'Ebook::create', $auth137);
    $routes->post('ebook/store', 'Ebook::store', $auth137);
    $routes->get('ebook/edit/(:num)', 'Ebook::edit/$1', $auth137);
    $routes->post('ebook/update/(:num)', 'Ebook::update/$1', $auth137);
    $routes->post('ebook/replace/(:num)', 'Ebook::replace/$1', $auth137);
    $routes->post('ebook/delete/(:num)', 'Ebook::delete/$1', $auth137);
    $routes->get('ebook/get-religion/(:num)', 'Ebook::getSubjectReligion/$1', $auth137);

    // File serving (all authenticated roles with ebook access)
    $auth1357 = ['filter' => 'auth:1,3,5,7'];
    $routes->get('ebook/file/read/(:num)', 'EbookFile::read/$1', $auth1357);
    $routes->get('ebook/file/download/(:num)', 'EbookFile::download/$1', $auth1357);

    // ── Absensi Guru ──────────────────────────────────────────────────────────
    $routes->get('teacher-attendance', 'TeacherAttendance::index', ['filter' => 'auth:1,7']);
    $routes->post('teacher-attendance/save', 'TeacherAttendance::save', ['filter' => 'auth:1,7']);
    $routes->post('teacher-attendance/submit-session', 'TeacherAttendance::submitSession', ['filter' => 'auth:1,7']);
    $routes->get('teacher-attendance/report', 'TeacherAttendance::report', ['filter' => 'auth:1,2,7']);
    $routes->get('teacher-attendance/grid-month', 'TeacherAttendance::gridMonth', ['filter' => 'auth:1,2,7']);
    $routes->get('teacher-attendance/grid-month/pdf', 'TeacherAttendance::gridMonthPdf', ['filter' => 'auth:1,2,7']);
    $routes->get('teacher-attendance/report/detail/(:num)', 'TeacherAttendance::reportDetail/$1', ['filter' => 'auth:1,2,7']);
    $routes->get('teacher-attendance/export-excel', 'TeacherAttendance::exportExcel', ['filter' => 'auth:1,2,7']);
    $routes->get('teacher-attendance/export-pdf', 'TeacherAttendance::exportPdf', ['filter' => 'auth:1,2,7']);
    $routes->get('teacher-attendance/my', 'TeacherAttendance::myAttendance', ['filter' => 'auth:3']);

});

// ==================== SISWA & ORANG TUA ROUTES ====================
$routes->group('siswa', ['namespace' => 'App\Controllers\Siswa', 'filter' => 'auth:4,5'], function ($routes) {
    $routes->get('grades/(:num)', 'Grades::index/$1');
    $routes->get('grades', 'Grades::index');
    $routes->get('grades/pdf/(:num)', 'Grades::pdf/$1');
    $routes->get('grades/rapor/(:num)', 'Grades::rapor/$1');
    $routes->get('grades/rapor-pdf/(:num)', 'Grades::raporPdf/$1');
    $routes->get('attendance', 'AttendanceController::index');
    $routes->get('schedules', 'Schedules::index');
    $routes->get('agendas', 'Agendas::index');
    $routes->get('agendas/(:num)/(:num)', 'Agendas::index/$1/$2');
    $routes->get('agendas/date/(:segment)', 'Agendas::byDate/$1');
    $routes->get('agendas/(:num)', 'Agendas::show/$1');
    $routes->get('student-notes', 'StudentNotes::index');
    
    // Ekskul (Siswa)
    $routes->get('ekskul', 'Ekskul::index');
    $routes->post('ekskul/daftar/(:num)', 'Ekskul::daftar/$1');
    $routes->get('ekskul/detail/(:num)', 'Ekskul::detail/$1');

    // Bimbingan Konseling (Siswa) - Pengajuan Janji Temu, Riwayat & Angket Karir
    $routes->get('counseling', 'Counseling::index');
    $routes->post('counseling/store', 'Counseling::store');
    $routes->get('counseling/cancel/(:num)', 'Counseling::cancel/$1');
    $routes->get('counseling/career', 'Counseling::career');
    $routes->post('counseling/save-career', 'Counseling::saveCareer');
    $routes->get('announcement', 'Announcement::index');

    // Asesmen BK
    $routes->get('asesmen', 'Assessment::index');
    $routes->get('asesmen/fill/(:num)', 'Assessment::fill/$1');
    $routes->post('asesmen/save-answer', 'Assessment::saveAnswer');
    $routes->post('asesmen/submit/(:num)', 'Assessment::submit/$1');
    $routes->get('asesmen/hasil/(:num)', 'Assessment::result/$1');


    // Student Location (Siswa only - role_id 5)
    $routes->get('location', 'Location::index', ['filter' => 'auth:5']);
    $routes->post('location/update', 'Location::update', ['filter' => 'auth:5']);
    $routes->get('announcement/show/(:num)', 'Announcement::show/$1');
    $routes->get('chat', 'Chat::index');
    $routes->get('chat/room/(:num)', 'Chat::room/$1');
    $routes->post('chat/send', 'Chat::send');
    $routes->get('chat/fetch/(:num)', 'Chat::fetch/$1');
    $routes->get('chat/clear-mentions/(:num)', 'Chat::clearMentions/$1');
    $routes->get('chat/csrf', 'Chat::csrf');

    $routes->get('profile', 'Profile::index');
    $routes->post('profile/update', 'Profile::update');

    // Pembayaran (integrasi web pembayaran - Khusus Sekolah Swasta)
    $routes->get('payment', 'Payment::index', ['filter' => 'privateschool']);

    // Kirim Tugas
    $routes->get('tugas', 'Tugas::index');
    $routes->get('tugas/(:num)', 'Tugas::show/$1');
    $routes->post('tugas/(:num)/submit', 'Tugas::submit/$1');
    $routes->post('tugas/upload-image', 'Tugas::uploadImage');

    $routes->get('cbt', 'Cbt::index', ['filter' => 'auth:5']);
    $routes->post('cbt/verifyToken/(:num)', 'Cbt::verifyToken/$1', ['filter' => 'auth:5']);
    $routes->post('cbt/ping', 'Cbt::ping', ['filter' => 'auth:5']);
    $routes->post('cbt/getTimerSync', 'Cbt::getTimerSync', ['filter' => 'auth:5']);
    $routes->get('cbt/getScore/(:num)', 'Cbt::getScore/$1', ['filter' => 'auth:5']);
    $routes->get('cbt/peraturan/(:num)', 'Cbt::peraturan/$1', ['filter' => 'auth:5']);
    $routes->get('cbt/mulai/(:num)', 'Cbt::mulai/$1', ['filter' => 'auth:5']);
    $routes->post('cbt/saveAnswer', 'Cbt::saveAnswer', ['filter' => 'auth:5']);
    $routes->post('cbt/submit/(:num)', 'Cbt::submit/$1', ['filter' => 'auth:5']);
    $routes->get('cbt/selesai/(:num)', 'Cbt::selesai/$1', ['filter' => 'auth:5']);
    $routes->get('cbt/hasil/(:num)', 'Cbt::hasil/$1', ['filter' => 'auth:5']);
    $routes->post('cbt/saveAnswersBulk', 'Cbt::saveAnswersBulk', ['filter' => 'auth:5']);
    $routes->post('cbt/keepAlive', 'Cbt::ping', ['filter' => 'auth:5']);
    $routes->get('cbt/refreshCsrf', 'Cbt::refreshCsrf', ['filter' => 'auth:5']);

    // Materi Pelajaran + Progress Tracking (lama — tetap aktif)
    $routes->get('materials',                        'Materials::index');
    $routes->get('materials/(:num)',                 'Materials::show/$1');
    $routes->post('materials/(:num)/complete',       'Materials::markComplete/$1');
    $routes->get('materials/(:num)/file',            'Materials::serveFile/$1');

    // ── PROSES BELAJAR — Hierarki Materi/Sub Materi + Diskusi + Kuis ──
    $routes->get('belajar',                          'Belajar::index');
    $routes->get('belajar/(:num)',                   'Belajar::subject/$1');
    $routes->get('belajar/sub/(:num)',               'Belajar::show/$1');
    $routes->post('belajar/sub/(:num)/complete',     'Belajar::markComplete/$1');
    $routes->post('belajar/sub/(:num)/segment/(:num)/complete', 'Belajar::markSegmentComplete/$1/$2');
    $routes->post('belajar/sub/(:num)/segment/(:num)/submit-task', 'Belajar::submitSegmentTask/$1/$2');
    $routes->get('belajar/sub/(:num)/segment/(:num)/file',      'Belajar::serveSegmentFile/$1/$2');
    $routes->get('belajar/sub/(:num)/file',          'Belajar::serveFile/$1');

    // Kuis Mandiri
    $routes->get('quiz',                             'Quiz::index');
    $routes->get('quiz/(:num)',                      'Quiz::show/$1');
    $routes->post('quiz/(:num)/mulai',               'Quiz::start/$1');
    $routes->get('quiz/kerjakan/(:num)',              'Quiz::kerjakan/$1');
    $routes->post('quiz/save-answer',                'Quiz::saveAnswer');
    $routes->post('quiz/save-bulk',                  'Quiz::saveBulk');
    $routes->post('quiz/(:num)/submit',              'Quiz::submit/$1');
    $routes->get('quiz/hasil/(:num)',                'Quiz::hasil/$1');

    // Perpustakaan Digital Siswa
    $routes->get('ebook', 'Ebook::index');
    $routes->get('ebook/read/(:num)', 'Ebook::read/$1');
    $routes->get('ebook/download/(:num)', 'Ebook::download/$1');
});

// ==================== OTHER ROUTES ====================
$routes->group('profile', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', 'Profile::index');
    $routes->get('change-password', 'Profile::changePassword');
    $routes->post('update-password', 'Profile::updatePassword');
    $routes->post('update-teacher', 'Profile::updateTeacher');
    $routes->post('add-education', 'Profile::addEducation');
    $routes->post('add-training', 'Profile::addTraining');
    $routes->post('delete-sub/(:segment)/(:num)', 'Profile::deleteSub/$1/$2');
    $routes->post('upload-document', 'Profile::uploadDocument');
    $routes->get('download-document/(:num)', 'Profile::downloadDocument/$1');
    $routes->post('delete-document/(:num)', 'Profile::deleteDocument/$1');
    $routes->get('documents', 'Profile::documents');
    $routes->get('preview-document/(:num)', 'Profile::previewDocument/$1');
});


// ==================== NOTIFICATIONS ROUTES ====================
// Diakses oleh semua role yang sudah login (filter 'auth' tanpa argumen = semua role)
$routes->group('notifications', ['filter' => 'auth', 'namespace' => 'App\Controllers'], function ($routes) {
    $routes->get('/',          'Notifications::index');
    $routes->get('count',      'Notifications::count');
    $routes->get('recent',     'Notifications::recent');
    $routes->get('read/(:num)', 'Notifications::markRead/$1');
    $routes->post('read/(:num)', 'Notifications::markRead/$1');
    $routes->post('read-all',  'Notifications::markAllRead');
});

// ==================== LEARNING ANALYTICS ROUTES ====================
// Diakses semua role yang sudah login — controller sendiri yang filter per role
$routes->group('learning', ['filter' => 'auth', 'namespace' => 'App\Controllers'], function ($routes) {
    // Siswa: profil belajar diri sendiri
    $routes->get('/',                   'LearningAnalytics::index');

    // Guru/Admin: monitoring kelas
    $routes->get('class',               'LearningAnalytics::classList');
    $routes->get('class/(:num)',        'LearningAnalytics::classDetail/$1');

    // Guru/Admin: detail satu siswa
    $routes->get('student/(:num)',      'LearningAnalytics::studentDetail/$1');
});

// ==================== ACADEMIC CALENDAR ROUTES ====================
// Kalender Akademik Terpadu — semua role yang sudah login
$routes->group('kalender', ['filter' => 'auth', 'namespace' => 'App\Controllers'], function ($routes) {
    $routes->get('/',        'AcademicCalendar::index');
    $routes->get('events',   'AcademicCalendar::events');  // JSON untuk FullCalendar
});

// ==================== FORUM DISKUSI ROUTES ====================
// Forum LMS — semua role yang sudah login, otorisasi dilakukan di controller
$routes->group('forum', ['filter' => 'auth', 'namespace' => 'App\Controllers'], function ($routes) {
    // Halaman utama — redirect sesuai role
    $routes->get('/',                               'Forum::index');

    // Guru/admin: pilih kelas
    $routes->get('kelas',                           'Forum::kelasList');

    // Daftar thread per kelas+mapel (subjectId=0 = belum pilih mapel)
    $routes->get('(:num)/(:num)',                   'Forum::threadList/$1/$2');

    // Detail thread
    $routes->get('thread/(:num)',                   'Forum::show/$1');

    // Buat thread baru
    $routes->post('(:num)/(:num)/store',            'Forum::storeThread/$1/$2');

    // Balas thread
    $routes->post('thread/(:num)/reply',            'Forum::storeReply/$1');

    // Moderasi thread (guru/admin)
    $routes->post('thread/(:num)/pin',              'Forum::pin/$1');
    $routes->post('thread/(:num)/lock',             'Forum::lock/$1');
    $routes->post('thread/(:num)/delete',           'Forum::deleteThread/$1');

    // Moderasi reply
    $routes->post('reply/(:num)/delete',            'Forum::deleteReply/$1');
    $routes->post('reply/(:num)/upvote',            'Forum::upvote/$1');
    $routes->post('reply/(:num)/best',              'Forum::setBestAnswer/$1');
});

// ==================== API ROUTES ====================
// API untuk Bridge Sync dari Dapodik Lokal ke Online
$routes->group('api', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    // Inbound Payment Info API (Khusus Sekolah Swasta)
    $routes->get('payment-info', 'PaymentApi::paymentInfo', ['filter' => 'privateschool']);

    // Dapodik Sync API - Receive data from bridge agent
    $routes->post('dapodik/receive', 'DapodikApi::receive');

    // AI Copilot & Smart Command Palette
    $routes->get('ai-copilot/actions', 'AiCopilot::getActions', ['filter' => 'auth']);
    $routes->post('ai-copilot/ask', 'AiCopilot::ask', ['filter' => 'auth']);
    $routes->get('ai-copilot/morning-briefing', 'AiCopilot::morningBriefing', ['filter' => 'auth']);
    $routes->get('ai-copilot/conversation/(:any)', 'AiCopilot::getConversationHistory/$1', ['filter' => 'auth']);
    $routes->post('ai-copilot/conversation/new', 'AiCopilot::newConversation', ['filter' => 'auth']);
});

// ==================== PUBLIC PAYMENT CHECK ROUTE ====================
// Halaman publik cek tagihan siswa (Khusus Sekolah Swasta)
$routes->get('cek-tagihan', 'PublicPayment::index', ['filter' => 'privateschool']);

// ==================== ADMIN FINANCE ROUTES ====================
// Modul Keuangan & SPP Sekolah Swasta (Roles 1=Superadmin, 2=Admin, 7=Staf/Bendahara)
$routes->group('admin/finance', ['filter' => ['auth:1,2,7', 'privateschool'], 'namespace' => 'App\Controllers\Admin\Finance'], function ($routes) {
    // Dashboard Keuangan
    $routes->get('/', 'FinanceDashboardController::index');
    $routes->get('dashboard', 'FinanceDashboardController::index');

    // Kasir Loket Pembayaran
    $routes->get('pembayaran', 'PembayaranController::index');
    $routes->post('pembayaran/bayar', 'PembayaranController::bayar');
    $routes->post('pembayaran/void/(:num)', 'PembayaranController::void/$1');
    $routes->get('pembayaran/cetak/(:num)', 'PembayaranController::cetak/$1');
    $routes->get('pembayaran/cetak-banyak', 'PembayaranController::cetakBanyak');
    $routes->post('pembayaran/cetak-banyak', 'PembayaranController::cetakBanyak');
    $routes->get('pembayaran/cetak-bukti', 'PembayaranController::cetakBukti');
    $routes->get('pembayaran/cetak-bukti/(:num)', 'PembayaranController::cetakBukti/$1');
    $routes->post('pembayaran/kirim-wa-bukti', 'PembayaranController::kirimWaBukti');
    $routes->get('pembayaran/search-siswa', 'PembayaranController::searchSiswa');

    // Pengaturan Notifikasi & Gateway WhatsApp (Redirect ke /admin/settings/payment untuk menghindari dualisme)
    $routes->get('wa-settings', function () {
        return redirect()->to(base_url('admin/settings/payment'));
    });
    $routes->post('wa-settings/save', function () {
        return redirect()->to(base_url('admin/settings/payment'));
    });

    // Pos Pembayaran
    $routes->get('pos-bayar', 'PosBayarController::index');
    $routes->post('pos-bayar/save', 'PosBayarController::save');
    $routes->post('pos-bayar/delete/(:num)', 'PosBayarController::delete/$1');

    // Jenis Bayar
    $routes->get('jenis-bayar', 'JenisBayarController::index');
    $routes->post('jenis-bayar/save', 'JenisBayarController::save');
    $routes->post('jenis-bayar/delete/(:num)', 'JenisBayarController::delete/$1');

    // Tagihan & Tarif Siswa
    $routes->get('tagihan', 'TagihanController::index');
    $routes->get('tagihan/index', 'TagihanController::index');
    $routes->get('tagihan/seting', 'TagihanController::index');
    $routes->get('tagihan/seting/(:num)', 'TagihanController::seting/$1');
    $routes->post('tagihan/generate/(:num)', 'TagihanController::generateClass/$1');
    $routes->post('tagihan/generate-class/(:num)', 'TagihanController::generateClass/$1');
    $routes->post('tagihan/generate-siswa/(:num)/(:num)', 'TagihanController::generateSiswa/$1/$2');
    $routes->post('tagihan/update-tarif', 'TagihanController::updateTarif');
    $routes->post('tagihan/delete-siswa/(:num)/(:num)', 'TagihanController::deleteSiswa/$1/$2');

    // Arus Kas & Transaksi Pos
    $routes->get('transaksi-pos', 'TransaksiPosController::index');
    $routes->post('transaksi-pos/sinkron/(:num)', 'TransaksiPosController::sinkron/$1');
    $routes->post('transaksi-pos/sinkron', 'TransaksiPosController::sinkron');
    $routes->get('transaksi-pos/sinkron/(:num)', function ($posId) {
        return redirect()->to(base_url("admin/finance/transaksi-pos/detail/{$posId}"));
    });
    $routes->get('transaksi-pos/sinkron', function () {
        return redirect()->to(base_url('admin/finance/transaksi-pos'));
    });
    $routes->get('transaksi-pos/detail/(:num)', 'TransaksiPosController::detail/$1');
    $routes->post('transaksi-pos/keluar', 'TransaksiPosController::keluar');
    $routes->post('transaksi-pos/masuk', 'TransaksiPosController::masuk');
    $routes->get('transaksi-pos/edit/(:num)', 'TransaksiPosController::edit/$1');
    $routes->post('transaksi-pos/update/(:num)', 'TransaksiPosController::update/$1');
    $routes->post('transaksi-pos/delete/(:num)', 'TransaksiPosController::delete/$1');
    $routes->get('transaksi-pos/export/(:num)', 'TransaksiPosController::export/$1');

    // Kasbon Pegawai
    $routes->get('kasbon', 'KasbonController::index');
    $routes->post('kasbon/save', 'KasbonController::save');
    $routes->post('kasbon/bayar', 'KasbonController::bayar');
    $routes->get('kasbon/riwayat/(:num)', 'KasbonController::riwayat/$1');
    $routes->post('kasbon/hapus-angsuran/(:num)', 'KasbonController::hapusAngsuran/$1');
    $routes->post('kasbon/delete/(:num)', 'KasbonController::delete/$1');
    $routes->get('kasbon/cetak/(:num)', 'KasbonController::cetak/$1');
    $routes->get('kasbon/laporan', 'KasbonController::laporan');

    // Laporan Keuangan & SPP Yayasan
    $routes->get('laporan', 'LaporanController::index');
    $routes->get('laporan/index', 'LaporanController::index');
    $routes->get('laporan/harian', 'LaporanController::harian');
    $routes->get('laporan/harian/print', 'LaporanController::harianPrint');
    $routes->get('laporan/harian/export', 'LaporanController::harianExport');
    $routes->get('laporan/periode', 'LaporanController::periode');
    $routes->get('laporan/periode/print', 'LaporanController::periodePrint');
    $routes->get('laporan/periode/export', 'LaporanController::periodeExport');
    $routes->get('laporan/yayasan', 'LaporanController::yayasan');
    $routes->get('laporan/yayasan/print', 'LaporanController::yayasanPrint');
    $routes->get('laporan/yayasan/export', 'LaporanController::yayasanExport');
    $routes->post('laporan/update-persentase-yayasan', 'LaporanController::updatePersentaseYayasan');
    $routes->get('laporan/tagihan', 'LaporanController::tagihan');
    $routes->get('laporan/tagihan/cetak/(:num)', 'LaporanController::cetakTagihan/$1');
    $routes->get('laporan/tagihan/detail/(:num)', 'LaporanController::tagihanDetail/$1');
    $routes->get('laporan/tagihan-detail/(:num)', 'LaporanController::tagihanDetail/$1');
    $routes->get('laporan/tagihan-detail-kelas/(:num)', 'LaporanController::tagihanDetailKelas/$1');
    $routes->get('laporan/tagihan/print', 'LaporanController::tagihanPrint');
    $routes->get('laporan/tagihan/export', 'LaporanController::tagihanExport');
    $routes->get('laporan/filter-tagihan', 'LaporanController::filterTagihan');
    $routes->get('laporan/filter-tagihan/print', 'LaporanController::printFilterTagihan');
    $routes->get('laporan/filter-tagihan/excel', 'LaporanController::excelTagihan');
    $routes->get('laporan/rekap-tunggakan', 'LaporanController::rekapTunggakan');
    $routes->get('laporan/rekap-tunggakan/print', 'LaporanController::rekapTunggakanPrint');
    $routes->get('laporan/rekap-tunggakan/print-siswa', 'LaporanController::rekapTunggakanSiswaPrint');
    $routes->post('laporan/kirim-wa-tunggakan', 'LaporanController::kirimWaTunggakan');
    $routes->post('laporan/kirim-wa-massal', 'LaporanController::kirimWaMassal');

    // Laporan Lain (Per Tahun, Per Bulan, Rentang)
    $routes->get('laporan-lain', 'LaporanLainController::index');
    $routes->get('laporan-lain/per-tahun', 'LaporanLainController::terimaPerTahun');
    $routes->get('laporan-lain/per-bulan', 'LaporanLainController::terimaBulanan');
    $routes->get('laporan-lain/rentang', 'LaporanLainController::terimaRentang');
    $routes->get('laporan-lain/export-per-tahun', 'LaporanLainController::exportPerTahun');
    $routes->get('laporan-lain/export-per-bulan', 'LaporanLainController::exportPerBulan');
    $routes->get('laporan-lain/export-rentang', 'LaporanLainController::exportRentang');

    // Migrator Data dari Aplikasi Bayaran Sibling
    $routes->get('migrator', 'MigratorController::index');
    $routes->get('migrator/preview', 'MigratorController::preview');
    $routes->post('migrator/execute', 'MigratorController::execute');
});
