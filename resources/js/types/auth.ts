export type Role = 'super-admin' | 'admin' | 'staff';

/** Only what HandleInertiaRequests shares. */
export type User = {
    name: string;
    email: string;
    role: Role | null;
    permissions: string[];
};

export type Auth = {
    user: User;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
