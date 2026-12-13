<?php
/**
 * DENTAL PRO - Front Controller
 * Single Entry Point for all requests
 */

define('DENTAL_PRO_INIT', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Router.php';

$router = new Router();

// Auth Routes
$router->get('login', 'AuthController@showLogin');
$router->post('login.submit', 'AuthController@login');
$router->get('logout', 'AuthController@logout');
$router->post('logout', 'AuthController@logout');

// Dashboard Routes
$router->get('', 'DashboardController@index');
$router->get('dashboard', 'DashboardController@index');

// Patients Routes
$router->get('patients', 'PatientController@index');
$router->get('patients/create', 'PatientController@create');
$router->post('patients/store', 'PatientController@store');
$router->get('patients/show', 'PatientController@show');
$router->get('patients/edit', 'PatientController@edit');
$router->post('patients/update', 'PatientController@update');
$router->post('patients/add_note', 'PatientController@addNote');
$router->post('patients/add_medical', 'PatientController@addMedicalHistory');
$router->post('patients/add_allergy', 'PatientController@addAllergy');

// Appointments Routes
$router->get('appointments', 'AppointmentController@index');
$router->get('appointments/create', 'AppointmentController@create');
$router->post('appointments/store', 'AppointmentController@store');
$router->post('appointments/status', 'AppointmentController@updateStatus');

// Medical Records & Visits Routes
$router->get('visits/create', 'VisitController@create');
$router->post('visits/store', 'VisitController@store');
$router->get('visits/show', 'VisitController@show');

// Dental Chart (Odontogram) Routes
$router->get('dental_chart', 'DentalChartController@index');
$router->post('dental_chart/update', 'DentalChartController@updateTooth');

// Treatments & Services Routes
$router->get('services', 'TreatmentController@services');
$router->post('services/store', 'TreatmentController@storeService');
$router->post('services/update', 'TreatmentController@updateService');
$router->get('treatment_plans', 'TreatmentController@plans');
$router->get('treatment_plans/create', 'TreatmentController@createPlan');
$router->post('treatment_plans/store', 'TreatmentController@storePlan');
$router->get('treatment_plans/show', 'TreatmentController@showPlan');
$router->post('treatment_plans/status', 'TreatmentController@updatePlanStatus');

// Prescriptions Routes
$router->get('prescriptions', 'PrescriptionController@index');
$router->get('prescriptions/create', 'PrescriptionController@create');
$router->post('prescriptions/store', 'PrescriptionController@store');
$router->get('prescriptions/show', 'PrescriptionController@show');

// Billing & Payments Routes
$router->get('invoices', 'BillingController@invoices');
$router->get('invoices/create', 'BillingController@createInvoice');
$router->post('invoices/store', 'BillingController@storeInvoice');
$router->get('invoices/show', 'BillingController@showInvoice');
$router->post('payments/record', 'BillingController@recordPayment');

// Cashbox & Expenses Routes
$router->get('cashbox', 'CashboxController@index');
$router->post('cashbox/transaction', 'CashboxController@recordTransaction');
$router->get('expenses', 'ExpenseController@index');
$router->post('expenses/store', 'ExpenseController@store');

// Inventory & Purchases Routes
$router->get('inventory', 'InventoryController@index');
$router->post('inventory/store_item', 'InventoryController@storeItem');
$router->post('inventory/record_movement', 'InventoryController@recordMovement');
$router->get('suppliers', 'InventoryController@suppliers');
$router->post('suppliers/store', 'InventoryController@storeSupplier');

// Laboratory Routes
$router->get('lab', 'LabController@index');
$router->post('lab/store_order', 'LabController@storeOrder');
$router->post('lab/status', 'LabController@updateOrderStatus');
$router->post('lab/store_lab', 'LabController@storeLab');

// Documents & Files Routes
$router->post('documents/upload', 'DocumentController@upload');
$router->get('documents/download', 'DocumentController@download');

// Reports Routes
$router->get('reports/financial', 'ReportController@financial');
$router->get('reports/medical', 'ReportController@medical');
$router->get('reports/inventory', 'ReportController@inventory');

// Settings, RBAC & Backup Routes
$router->get('settings', 'SettingController@index');
$router->post('settings/update_clinic', 'SettingController@updateClinic');
$router->post('settings/store_user', 'SettingController@storeUser');
$router->post('settings/backup', 'SettingController@createBackup');

// AI Assistant Routes
$router->get('ai', 'AIController@index');
$router->post('ai/ask', 'AIController@ask');

// Dispatch incoming request
$router->dispatch();
