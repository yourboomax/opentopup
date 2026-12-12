export interface StoreSettings {
    name: string;
    tagline: string | null;
    logo_url: string | null;
    primary_color: string;
    accent_color: string;
    support_email: string | null;
    support_whatsapp: string | null;
    instagram: string | null;
    tiktok: string | null;
    announcement: string | null;
    footer_note: string | null;
}

export interface Showcase {
    repository_url: string | null;
    partner: { name: string; url: string; api_url: string; docs_url: string; payment_url: string };
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
}

export interface SharedProps {
    store: StoreSettings;
    auth: { user: AuthUser | null };
    customer: { email: string; phone: string | null; name: string } | null;
    flash: { success: string | null; error: string | null };
    locale: string;
    locales: string[];
    translations: Record<string, string>;
    demoLogin: { email: string; password: string } | null;
    showcase: Showcase | null;
    errors: Record<string, string>;
    [key: string]: unknown;
}

export type OrderStatus =
    'pending' | 'paid' | 'processing' | 'completed' | 'failed' | 'expired' | 'cancelled' | 'refunded';

export type PaymentGroup = 'qris' | 'ewallet' | 'virtual_account' | 'bank_transfer' | 'retail';

export interface Option {
    value: string;
    label: string;
}

export interface Category {
    id: number;
    name: string;
    slug: string;
    icon: string;
}

export interface ProductCard {
    id: number;
    category_id: number;
    name: string;
    slug: string;
    publisher: string | null;
    image_url: string | null;
    accent_color: string | null;
    is_popular: boolean;
}

export interface Banner {
    id: number;
    title: string;
    subtitle: string | null;
    cta_label: string | null;
    link: string | null;
    image_url: string | null;
    theme: 'brand' | 'sunset' | 'ocean' | 'forest' | 'night';
}

export interface AccountField {
    key: string;
    label: string;
    placeholder: string;
    inputmode: 'numeric' | 'text' | 'tel' | 'email';
    options: string[] | null;
}

export interface FlashSale {
    ends_at: string;
    stock_left: number | null;
    stock: number | null;
}

export interface Denomination {
    id: number;
    name: string;
    group_name: string | null;
    price: number;
    original_price: number | null;
    flash_sale: FlashSale | null;
}

export interface CheckoutPaymentMethod {
    id: number;
    name: string;
    code: string;
    group: PaymentGroup;
    logo_url: string | null;
    fee_flat: number;
    fee_percent: number;
    min_amount: number;
    max_amount: number | null;
    // A manual transfer that gets a small unique amount added at checkout.
    unique_code: boolean;
}

export interface PaymentInstruction {
    type: 'transfer' | 'virtual_account' | 'qris' | 'redirect';
    reference: string | null;
    pay_code: string | null;
    account_name: string | null;
    qr_string: string | null;
    checkout_url: string | null;
    expires_at: string | null;
    steps: string[];
}

export interface Invoice {
    invoice: string;
    status: OrderStatus;
    status_label: string;
    product: { name: string; slug: string | null; image_url: string | null; accent_color: string | null };
    item: string;
    payment_method: string;
    payment_group: PaymentGroup | null;
    gateway: string;
    account: { label: string; value: string }[];
    contact_phone: string | null;
    contact_email: string | null;
    price: number;
    discount: number;
    promo_code: string | null;
    flash_sale: boolean;
    fee: number;
    unique_code: number;
    total: number;
    payment: PaymentInstruction | null;
    serial_number: string | null;
    created_at: string;
    expires_at: string | null;
    paid_at: string | null;
    completed_at: string | null;
    timeline: { id: number; status: OrderStatus; label: string; at: string }[];
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
}
