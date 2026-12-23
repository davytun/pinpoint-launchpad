export type Role = 'superadmin' | 'analyst' | 'compliance' | 'investor_relations';

export const teamRoles: { value: Role; label: string; hint: string }[] = [
    { value: 'superadmin', label: 'Super Admin', hint: 'Full access: every desk, revenue, team and settings.' },
    { value: 'analyst', label: 'Analyst', hint: 'Founder desk: audits, documents, messages and self-scans.' },
    { value: 'compliance', label: 'Compliance', hint: 'Investor desk: KYC reviews and investor accounts.' },
    { value: 'investor_relations', label: 'Investor Relations', hint: 'Investor desk: dealflow, Spotlight and announcements.' },
];
