import { md5 } from '@/lib/md5';
import { PAYHERE_DUMMY_CONFIG } from '@/lib/catalog-data';

const SANDBOX_MERCHANT_SECRET =
  process.env.NEXT_PUBLIC_PAYHERE_MERCHANT_SECRET ||
  'MjI1NDI4MDE5MzE4NjI5NDc1MjAxMjc4NDUzMTI0MjA0Nzg5NjE=';

export interface PayHereHashResult {
  merchant_id: string;
  order_id: string;
  amount: string;
  currency: string;
  hash: string;
  sandbox: boolean;
  checkout_url: string;
  generated_at: string;
}

/** Client-side PayHere checkout hash (sandbox / static export). */
export function generatePayHereHash(params: {
  order_id: string;
  amount: number;
  currency?: string;
  merchant_id?: string;
  merchant_secret?: string;
}): PayHereHashResult {
  const merchant_id = params.merchant_id || PAYHERE_DUMMY_CONFIG.merchantId;
  const merchant_secret = params.merchant_secret || SANDBOX_MERCHANT_SECRET;
  const currency = params.currency || 'LKR';
  const formattedAmount = Number(params.amount).toFixed(2);

  const hashedSecret = md5(String(merchant_secret)).toUpperCase();
  const rawString = `${merchant_id}${params.order_id}${formattedAmount}${currency}${hashedSecret}`;
  const hash = md5(rawString).toUpperCase();

  return {
    merchant_id,
    order_id: params.order_id,
    amount: formattedAmount,
    currency,
    hash,
    sandbox: true,
    checkout_url: 'https://sandbox.payhere.lk/pay/checkout',
    generated_at: new Date().toISOString(),
  };
}
