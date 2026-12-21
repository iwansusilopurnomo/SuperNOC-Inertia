export interface AuthUser {
    id: number;
    name: string;
    email: string;
    avatar_url?: string | null;
    department?: string | null;
    roles: string[];
    permissions: string[];
    is_super_admin?: boolean;
}

export interface BrandingSettings {
    brand_name: string;
    brand_subtitle: string;
    logo_url: string | null;
    favicon_url: string | null;
}

export interface SharedPageProps {
    auth: {
        user: AuthUser | null;
    };
    flash: {
        success?: string | null;
        error?: string | null;
    };
    appName: string;
    branding?: BrandingSettings;
    [key: string]: unknown;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}
