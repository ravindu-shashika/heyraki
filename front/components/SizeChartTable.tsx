'use client';

import React from 'react';

export type SizeChartData = {
  unit?: string;
  measures?: string[];
  rows?: Record<string, Record<string, string>>;
} | null | undefined;

export function hasSizeChart(chart: SizeChartData): boolean {
  if (!chart) return false;
  const measures = chart.measures || [];
  const rows = chart.rows || {};
  return measures.length > 0 && Object.keys(rows).length > 0;
}

export default function SizeChartTable({
  chart,
  className = '',
}: {
  chart: SizeChartData;
  className?: string;
}) {
  if (!hasSizeChart(chart) || !chart) return null;

  const unit = chart.unit === 'cm' ? 'cm' : 'in';
  const measures = chart.measures || [];
  const rows = chart.rows || {};

  return (
    <div className={`overflow-x-auto ${className}`}>
      <table className="min-w-full text-xs border-collapse">
        <thead>
          <tr className="border-b border-zinc-200 text-left">
            <th className="py-2 pr-3 font-bold">Size</th>
            {measures.map((measure) => (
              <th key={measure} className="py-2 px-2 font-bold">
                {measure} ({unit})
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {Object.keys(rows).map((size) => (
            <tr key={size} className="border-b border-zinc-100">
              <td className="py-2 pr-3 font-semibold">{size}</td>
              {measures.map((measure) => (
                <td key={measure} className="py-2 px-2 font-mono tabular-nums">
                  {rows[size]?.[measure] || '—'}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
