export type Role = 'supervisor' | 'staff' | 'controller';

export interface User {
    id: number;
    name: string;
    username: string;
    role: Role;
    role_label: string;
    email: string | null;
}

export interface NotificationItem {
    id: number;
    type: 'request_submitted' | 'request_approved' | 'request_rejected' | 'request_for_delivery' | 'request_received';
    title: string;
    message: string;
    request_id: number | null;
    request_code: string | null;
    read: boolean;
    created_at: string;
}

export interface SharedData {
    name: string;
    auth: { user: User | null };
    flash: { success: string | null };
    notifications: { unread: number; recent: NotificationItem[]; pending_approvals: number | null } | null;
    branches: { id: number; name: string }[];
    errors: Record<string, string>;
    [key: string]: unknown;
}

export type RequestStatus = 'pending' | 'approved' | 'received' | 'rejected';

export interface RequestLine {
    id: number;
    name: string;
    unit: string;
    location: string | null;
    on_hand: number;
    quantity: number;
    quantity_approved: number | null;
}

export interface InventoryRequestRow {
    id: number;
    request_code: string;
    branch: string;
    date: string;
    status: RequestStatus;
    items_count: number;
    total_qty: number;
    notes: string | null;
    rejection_reason: string | null;
    controller_remarks?: string | null;
    requester: string | null;
    reviewed_at: string | null;
    approved_at: string | null;
    received_at: string | null;
    receiver: string | null;
    items: RequestLine[];
}

export interface ItemOption {
    id: number;
    branch_id: number | null;
    name: string;
    unit: string;
    qty_on_hand?: number;
    unit_price?: number;
    location?: string | null;
}

export interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PageLink[];
    from: number | null;
    to: number | null;
    total: number;
}

export interface StockTransactionRow {
    id: number;
    item: string;
    branch: string | null;
    unit: string;
    location: string | null;
    quantity: number;
    unit_price: number | null;
    amount: number | null;
    notes: string | null;
    supplier: string | null;
    user: string;
    created_at: string;
}

export interface RecordItem {
    id: number;
    branch_id: number | null;
    branch: string | null;
    name: string;
    category_id: number;
    unit_price: number;
    category: string | null;
    location: string | null;
    qty_on_hand: number;
    unit: string;
    reorder_level: number;
    status: string;
    archived_at: string | null;
    updated_at: string;
}

export interface StockMovement {
    id: number;
    type: 'stock_in' | 'stock_out' | 'request_approval';
    item: string;
    branch: string | null;
    unit: string;
    quantity: number;
    notes: string | null;
    created_at: string;
    user?: string;
}

export interface OverviewItem {
    id: number;
    name: string;
    branch: string | null;
    category: string | null;
    location: string | null;
    qty_on_hand: number;
    unit: string;
    reorder_level: number;
    status: string;
}

export interface TimelineEntry {
    id: number;
    from: RequestStatus | null;
    to: RequestStatus;
    by: string | null;
    remarks: string | null;
    at: string;
}

export interface FlowDay {
    date: string;
    in: number;
    out: number;
    unpriced: number;
}

export interface CategoryValue {
    id: number;
    name: string;
    items: number;
    value: number;
}

export interface DashboardCharts {
    flow: FlowDay[];
    categories: CategoryValue[];
}

export interface SupplierOption {
    id: number;
    name: string;
}

export interface SupplierRow extends SupplierOption {
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    deliveries: number;
    purchased: number;
    archived: boolean;
}
