/**
 * Admin emails – users with these emails are redirected to Admin Panel after login.
 * Add your admin email(s) here. Comparison is case-insensitive.
 *
 * Default admin (register once via register.html):
 *   Email: admin@loanbank.com
 *   Password: admin123
 */
export const ADMIN_EMAILS = [
  'admin@loanbank.com',
  'admin@example.com'
];

export function isAdminEmail(email) {
  if (!email || typeof email !== 'string') return false;
  return ADMIN_EMAILS.map(e => e.toLowerCase()).includes(email.toLowerCase().trim());
}
