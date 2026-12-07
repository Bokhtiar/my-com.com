<?php

namespace App\Enums;

/**
 * What a store user may do. Each case is also a Gate ability: @can('catalog'), can:catalog
 * Which role gets which permission: StoreRole::permissions()
 */
enum Permission: string
{
    case Orders = 'orders';        // see orders, change status, print invoice
    case Stock = 'stock';          // see stock, add/remove, low-stock limit
    case Catalog = 'catalog';      // products, categories, banners
    case Reports = 'reports';      // dashboard sales numbers
    case Staff = 'staff';          // invite, change role, remove
    case Settings = 'settings';    // shop info, domain, payment keys
    case Billing = 'billing';      // plan and invoices
}
