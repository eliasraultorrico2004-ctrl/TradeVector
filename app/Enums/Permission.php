<?php

namespace App\Enums;

/** Permisos separados por responsabilidad, sin acceso implícito a conversaciones. */
enum Permission: string
{
    case ReviewListings = 'listings.review';
    case ReviewReports = 'reports.review';
    case SuspendAccounts = 'accounts.suspend';
    case ManageCatalog = 'catalog.manage';
    case ManageRoles = 'roles.manage';
    case ViewMetrics = 'metrics.view';
    case ManageSupport = 'support.manage';
    case ManageOperations = 'operations.manage';
}
