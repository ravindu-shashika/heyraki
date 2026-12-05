/** Sri Lanka local mobile: exactly 10 digits (e.g. 0771234567). */
export const PHONE_DIGIT_COUNT = 10;
export const PHONE_PATTERN = /^\d{10}$/;
export const PHONE_ERROR = 'Enter a valid 10-digit phone number (e.g. 0771234567).';

export function digitsOnly(value: string): string {
  return value.replace(/\D/g, '');
}

export function sanitizePhoneInput(value: string): string {
  return digitsOnly(value).slice(0, PHONE_DIGIT_COUNT);
}

export function isValidPhone(value: string): boolean {
  return PHONE_PATTERN.test(digitsOnly(value));
}
