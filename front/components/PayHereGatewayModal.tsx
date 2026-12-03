'use client';

import React, { useState, useEffect } from 'react';
import {
  ShieldCheck,
  Lock,
  CreditCard,
  Smartphone,
  CheckCircle2,
  X,
  Code2,
  RefreshCw,
  ArrowRight,
  Copy,
  Check,
} from 'lucide-react';
import { PAYHERE_DUMMY_CONFIG, formatLKR } from '@/lib/catalog-data';
import { generatePayHereHash } from '@/lib/payhere-hash';

export interface CustomerCheckoutDetails {
  firstName: string;
  lastName: string;
  email: string;
  phone: string;
  address: string;
  city: string;
}

export interface CompletedOrderReceipt {
  orderId: string;
  paymentId: string;
  amount: number;
  currency: string;
  hash: string;
  merchantId: string;
  customer: CustomerCheckoutDetails;
  paymentMethod: string;
  paidAt: string;
  itemCount: number;
}

interface PayHereGatewayModalProps {
  isOpen: boolean;
  onClose: () => void;
  orderId: string;
  amount: number;
  itemCount: number;
  itemsSummary: string;
  customer: CustomerCheckoutDetails;
  onPaymentSuccess: (receipt: CompletedOrderReceipt) => void;
}

export default function PayHereGatewayModal({
  isOpen,
  onClose,
  orderId,
  amount,
  itemCount,
  itemsSummary,
  customer,
  onPaymentSuccess,
}: PayHereGatewayModalProps) {
  const [step, setStep] = useState<'method' | 'otp' | 'processing' | 'success'>('method');
  const [selectedCardIdx, setSelectedCardIdx] = useState<number>(0);
  const [cardNumber, setCardNumber] = useState(PAYHERE_DUMMY_CONFIG.testCards[0].number);
  const [expiry, setExpiry] = useState(PAYHERE_DUMMY_CONFIG.testCards[0].expiry);
  const [cvv, setCvv] = useState(PAYHERE_DUMMY_CONFIG.testCards[0].cvv);
  const [cardHolder, setCardHolder] = useState(
    `${customer.firstName} ${customer.lastName}`.toUpperCase()
  );
  const [otpCode, setOtpCode] = useState('123456');
  const [hashData, setHashData] = useState<{
    merchant_id: string;
    hash: string;
    amount: string;
    currency: string;
    checkout_url: string;
  } | null>(null);
  const [loadingHash, setLoadingHash] = useState(false);
  const [showPayloadInspector, setShowPayloadInspector] = useState(false);
  const [copiedHash, setCopiedHash] = useState(false);

  useEffect(() => {
    if (!isOpen) return;

    setLoadingHash(true);
    try {
      const data = generatePayHereHash({
        order_id: orderId,
        amount,
        currency: 'LKR',
      });
      setStep('method');
      setCardHolder(`${customer.firstName} ${customer.lastName}`.toUpperCase());
      setHashData(data);
    } catch (err) {
      console.error('Error generating PayHere hash:', err);
    } finally {
      setLoadingHash(false);
    }
  }, [isOpen, orderId, amount, customer.firstName, customer.lastName]);

  if (!isOpen) return null;

  const handleSelectPresetCard = (index: number) => {
    setSelectedCardIdx(index);
    const preset = PAYHERE_DUMMY_CONFIG.testCards[index];
    setCardNumber(preset.number);
    setExpiry(preset.expiry === 'N/A' ? '12/28' : preset.expiry);
    setCvv(preset.cvv === 'N/A' ? '123' : preset.cvv);
    setOtpCode(preset.otp);
  };

  const handleProceedToOtp = (e: React.FormEvent) => {
    e.preventDefault();
    setStep('otp');
  };

  const handleVerifyOtp = (e: React.FormEvent) => {
    e.preventDefault();
    setStep('processing');
    setTimeout(() => {
      const paymentId = `PH-${Math.floor(320000000 + Math.random() * 9000000)}`;
      const receipt: CompletedOrderReceipt = {
        orderId,
        paymentId,
        amount,
        currency: 'LKR',
        hash: hashData?.hash || 'E48A9B2F7D10C3A854129B7E6F0C1D3A',
        merchantId: hashData?.merchant_id || PAYHERE_DUMMY_CONFIG.merchantId,
        customer,
        paymentMethod: PAYHERE_DUMMY_CONFIG.testCards[selectedCardIdx].brand,
        paidAt: new Date().toLocaleString('en-LK', {
          dateStyle: 'medium',
          timeStyle: 'short',
        }),
        itemCount,
      };
      setStep('success');
      onPaymentSuccess(receipt);
    }, 900);
  };

  const handleCopyHash = () => {
    if (!hashData?.hash) return;
    navigator.clipboard.writeText(hashData.hash);
    setCopiedHash(true);
    setTimeout(() => setCopiedHash(false), 1800);
  };

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4 overflow-y-auto"
      role="dialog"
      aria-modal="true"
      aria-labelledby="payhere-modal-title"
    >
      <div className="relative w-full max-w-lg bg-white border border-zinc-900 rounded-xl shadow-2xl overflow-hidden my-8">
        {/* Top PayHere Sandbox Header Bar */}
        <div className="bg-[#0F172A] text-white px-6 py-4 flex items-center justify-between border-b border-zinc-800">
          <div className="flex items-center gap-3">
            <div className="w-9 h-9 rounded-lg bg-[#2563EB] flex items-center justify-center font-black tracking-tight text-white text-sm">
              PH
            </div>
            <div>
              <div className="flex items-center gap-2">
                <h3 id="payhere-modal-title" className="font-bold text-sm tracking-tight">
                  PayHere Payment Gateway
                </h3>
                <span className="text-[11px] font-mono uppercase tracking-wider text-amber-300">
                  · SANDBOX TEST
                </span>
              </div>
              <p className="text-xs text-slate-300 font-mono">
                Merchant ID: {hashData?.merchant_id || PAYHERE_DUMMY_CONFIG.merchantId} · HEYRAKI LANKA (PVT) LTD
              </p>
            </div>
          </div>
          <button
            onClick={onClose}
            className="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors"
            aria-label="Close payment gateway"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {/* Order Amount & Security Strip */}
        <div className="bg-zinc-100 px-6 py-3.5 border-b border-zinc-200 flex items-center justify-between">
          <div>
            <p className="text-xs text-zinc-500 font-mono">ORDER #{orderId}</p>
            <p className="text-xs text-zinc-700 font-medium truncate max-w-[230px]">
              {itemsSummary}
            </p>
          </div>
          <div className="text-right">
            <p className="text-[11px] text-zinc-500 uppercase tracking-wider">Total Payable</p>
            <p className="text-lg font-extrabold font-mono tabular-nums text-zinc-950">
              {formatLKR(amount)}
            </p>
          </div>
        </div>

        {/* Main Modal Body */}
        <div className="p-6">
          {/* Pre-configured Sandbox Credentials Banner */}
          <div className="mb-5 p-3.5 bg-blue-50/80 border border-blue-200 rounded-lg">
            <div className="flex items-center justify-between mb-2">
              <span className="text-xs font-bold text-blue-950 flex items-center gap-1.5">
                <ShieldCheck className="w-4 h-4 text-blue-700" />
                Pre-Configured Dummy Sandbox Cards (Click to Auto-Fill)
              </span>
              <button
                type="button"
                onClick={() => setShowPayloadInspector(!showPayloadInspector)}
                className="text-[11px] font-mono font-semibold text-blue-700 hover:text-blue-900 underline flex items-center gap-1"
              >
                <Code2 className="w-3.5 h-3.5" />
                {showPayloadInspector ? 'Hide Hash' : 'Inspect Hash'}
              </button>
            </div>
            <div className="grid grid-cols-3 gap-2">
              {PAYHERE_DUMMY_CONFIG.testCards.map((card, idx) => (
                <button
                  key={card.brand}
                  type="button"
                  onClick={() => handleSelectPresetCard(idx)}
                  className={`text-left p-2 rounded border transition-colors ${
                    selectedCardIdx === idx
                      ? 'bg-blue-950 text-white border-blue-950'
                      : 'bg-white text-zinc-800 border-zinc-300 hover:border-zinc-500'
                  }`}
                >
                  <p className="text-[11px] font-bold truncate">{card.brand}</p>
                  <p
                    className={`text-[10px] font-mono truncate ${
                      selectedCardIdx === idx ? 'text-blue-200' : 'text-zinc-500'
                    }`}
                  >
                    {card.number.slice(-9)}
                  </p>
                </button>
              ))}
            </div>

            {/* Expandable Cryptographic MD5 Hash & Payload Inspector */}
            {showPayloadInspector && (
              <div className="mt-3 pt-3 border-t border-blue-200 text-[11px] font-mono text-zinc-800 space-y-1.5">
                <div className="flex items-center justify-between">
                  <span className="text-zinc-500">Server Hash Endpoint:</span>
                  <span className="font-semibold text-blue-900">POST /api/payhere/hash</span>
                </div>
                <div className="flex items-center justify-between">
                  <span className="text-zinc-500">Merchant ID:</span>
                  <span>{hashData?.merchant_id || '1211149'}</span>
                </div>
                <div className="flex items-center justify-between gap-2">
                  <span className="text-zinc-500 shrink-0">MD5 Signed Hash:</span>
                  <div className="flex items-center gap-1.5 min-w-0">
                    <span className="truncate bg-white px-1.5 py-0.5 rounded border border-blue-200 text-[10px]">
                      {loadingHash ? 'Generating...' : hashData?.hash || 'N/A'}
                    </span>
                    <button
                      type="button"
                      onClick={handleCopyHash}
                      className="p-1 hover:bg-blue-100 rounded text-blue-800"
                      title="Copy MD5 Hash"
                    >
                      {copiedHash ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
                    </button>
                  </div>
                </div>
              </div>
            )}
          </div>

          {step === 'method' && (
            <form onSubmit={handleProceedToOtp} className="space-y-4">
              {selectedCardIdx < 2 ? (
                <>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">
                      Card Number (Sandbox Pre-Filled)
                    </label>
                    <div className="relative">
                      <input
                        type="text"
                        required
                        value={cardNumber}
                        onChange={(e) => setCardNumber(e.target.value)}
                        className="w-full px-3.5 py-2.5 text-sm font-mono bg-zinc-50 border border-zinc-300 rounded-lg focus:outline-none focus:border-zinc-900"
                      />
                      <CreditCard className="w-4 h-4 text-zinc-400 absolute right-3.5 top-3" />
                    </div>
                  </div>

                  <div className="grid grid-cols-2 gap-3">
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Expiry (MM/YY)
                      </label>
                      <input
                        type="text"
                        required
                        value={expiry}
                        onChange={(e) => setExpiry(e.target.value)}
                        className="w-full px-3.5 py-2.5 text-sm font-mono bg-zinc-50 border border-zinc-300 rounded-lg focus:outline-none focus:border-zinc-900"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        CVV / CVC
                      </label>
                      <input
                        type="text"
                        required
                        value={cvv}
                        onChange={(e) => setCvv(e.target.value)}
                        className="w-full px-3.5 py-2.5 text-sm font-mono bg-zinc-50 border border-zinc-300 rounded-lg focus:outline-none focus:border-zinc-900"
                      />
                    </div>
                  </div>

                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">
                      Name on Card
                    </label>
                    <input
                      type="text"
                      required
                      value={cardHolder}
                      onChange={(e) => setCardHolder(e.target.value)}
                      className="w-full px-3.5 py-2.5 text-sm bg-zinc-50 border border-zinc-300 rounded-lg focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                </>
              ) : (
                <div className="p-4 bg-zinc-50 border border-zinc-200 rounded-lg text-center space-y-2">
                  <Smartphone className="w-8 h-8 mx-auto text-blue-700" />
                  <p className="text-sm font-bold text-zinc-900">
                    PayHere LankaQR / Mobile Wallet Sandbox
                  </p>
                  <p className="text-xs text-zinc-600">
                    Linked test mobile number: <span className="font-mono font-semibold">{customer.phone}</span>
                  </p>
                  <p className="text-[11px] font-mono text-zinc-500">
                    Token: {PAYHERE_DUMMY_CONFIG.testCards[2].number}
                  </p>
                </div>
              )}

              <button
                type="submit"
                className="w-full py-3.5 px-6 bg-[#111111] hover:bg-zinc-800 text-white font-bold text-sm rounded-lg transition-colors flex items-center justify-center gap-2 cursor-pointer"
              >
                <Lock className="w-4 h-4" />
                <span>Authorize {formatLKR(amount)} via PayHere</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </form>
          )}

          {step === 'otp' && (
            <form onSubmit={handleVerifyOtp} className="space-y-4">
              <div className="p-4 bg-amber-50 border border-amber-200 rounded-lg">
                <p className="text-xs font-bold text-amber-950">
                  Sandbox 3D-Secure OTP Verification
                </p>
                <p className="text-xs text-amber-900 mt-1">
                  Enter the pre-configured PayHere test OTP code <span className="font-mono font-bold">123456</span> to simulate instant bank authorization.
                </p>
              </div>

              <div>
                <label className="block text-xs font-semibold text-zinc-700 mb-1">
                  One-Time Passcode (Pre-filled for Testing)
                </label>
                <input
                  type="text"
                  required
                  value={otpCode}
                  onChange={(e) => setOtpCode(e.target.value)}
                  className="w-full px-4 py-3 text-center text-lg font-mono font-bold tracking-[0.35em] bg-zinc-50 border border-zinc-900 rounded-lg focus:outline-none"
                />
              </div>

              <div className="flex items-center gap-3">
                <button
                  type="button"
                  onClick={() => setStep('method')}
                  className="px-4 py-3 text-xs font-semibold text-zinc-700 border border-zinc-300 rounded-lg hover:bg-zinc-100"
                >
                  Back
                </button>
                <button
                  type="submit"
                  className="flex-1 py-3 px-6 bg-[#2563EB] hover:bg-blue-700 text-white font-bold text-sm rounded-lg transition-colors flex items-center justify-center gap-2 cursor-pointer"
                >
                  <CheckCircle2 className="w-4 h-4" />
                  <span>Confirm Sandbox Payment</span>
                </button>
              </div>
            </form>
          )}

          {step === 'processing' && (
            <div className="py-10 text-center space-y-3">
              <RefreshCw className="w-8 h-8 text-blue-600 animate-spin mx-auto" />
              <p className="text-sm font-bold text-zinc-900">
                Verifying PayHere Sandbox Transaction...
              </p>
              <p className="text-xs text-zinc-500 font-mono">
                Validating MD5 signature & dispatching webhook status_code=2
              </p>
            </div>
          )}
        </div>

        {/* Footer Security Verification Note */}
        <div className="bg-zinc-50 px-6 py-3 border-t border-zinc-200 flex items-center justify-between text-[11px] text-zinc-500">
          <span>Central Bank of Sri Lanka Approved Gateway</span>
          <span className="font-mono">PCI-DSS Level 1</span>
        </div>
      </div>
    </div>
  );
}
