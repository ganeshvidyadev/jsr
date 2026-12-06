<?php

namespace App\Enums;

enum Permission: string
{
    case ViewDashboard = 'dashboard.view';
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';
    case ManageCustomers = 'customers.manage';
    case ManageOperators = 'operators.manage';
    case VerifyOperators = 'operators.verify';
    case ManageAircraft = 'aircraft.manage';
    case ManageLocations = 'locations.manage';
    case ManageCharterRequests = 'charter-requests.manage';
    case ManageOperatorQuotes = 'operator-quotes.manage';
    case ManageCustomerQuotes = 'customer-quotes.manage';
    case OverridePricing = 'pricing.override';
    case ManageBookings = 'bookings.manage';
    case ConfirmOperatorBooking = 'bookings.operator-confirm';
    case ManagePayments = 'payments.manage';
    case ManageInvoices = 'invoices.manage';
    case ManageRefunds = 'refunds.manage';
    case ManageCrm = 'crm.manage';
    case ViewFinancials = 'financials.view';
    case ManageDocuments = 'documents.manage';
    case ViewAuditLogs = 'audit-logs.view';
    case ManagePackages = 'packages.manage';
    case ManageMargins = 'pricing.margin';
    case ChangeAdminPassword = 'users.change-admin-password';
    case ManageCommunications = 'communications.manage';
}
