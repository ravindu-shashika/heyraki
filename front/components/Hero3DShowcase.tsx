'use client';

import React, { useState, useRef } from 'react';
import { motion, useMotionValue, useSpring, useTransform } from 'motion/react';
import { Rotate3d, Sparkles } from 'lucide-react';
import GarmentVisual from '@/components/GarmentVisual';
import { Product, formatLKR } from '@/lib/catalog-data';

interface Hero3DShowcaseProps {
  products: Product[];
  onInspectProduct: (product: Product) => void;
}

export default function Hero3DShowcase({
  products,
  onInspectProduct,
}: Hero3DShowcaseProps) {
  const stageRef = useRef<HTMLDivElement>(null);
  const [activeIndex, setActiveIndex] = useState(0);
  const [viewSide, setViewSide] = useState<'front' | 'back'>('front');

  const featuredTees = products.slice(0, 4);
  const currentTee = featuredTees[activeIndex] || products[0];

  const mouseX = useMotionValue(0);
  const mouseY = useMotionValue(0);

  const springCfg = { stiffness: 140, damping: 18, mass: 0.8 };
  const stageRotateX = useSpring(useTransform(mouseY, [-0.5, 0.5], [16, -16]), springCfg);
  const stageRotateY = useSpring(useTransform(mouseX, [-0.5, 0.5], [-22, 22]), springCfg);
  const glowX = useSpring(useTransform(mouseX, [-0.5, 0.5], [-20, 20]), springCfg);
  const glowY = useSpring(useTransform(mouseY, [-0.5, 0.5], [-16, 16]), springCfg);

  const handleStageMove = (e: React.PointerEvent<HTMLDivElement>) => {
    if (!stageRef.current) return;
    const rect = stageRef.current.getBoundingClientRect();
    mouseX.set((e.clientX - rect.left) / rect.width - 0.5);
    mouseY.set((e.clientY - rect.top) / rect.height - 0.5);
  };

  const handleStageLeave = () => {
    mouseX.set(0);
    mouseY.set(0);
  };

  return (
    <div
      ref={stageRef}
      onPointerMove={handleStageMove}
      onPointerLeave={handleStageLeave}
      style={{ perspective: '1400px' }}
      className="relative w-full h-[390px] sm:h-[440px] lg:h-[470px] flex flex-col items-center justify-center select-none"
    >
      {/* Soft 3D Ambient Spotlight Behind Garment (No Grid or Dashed Boxes) */}
      <motion.div
        style={{
          x: glowX,
          y: glowY,
        }}
        className="absolute w-72 sm:w-88 h-72 sm:h-88 rounded-full bg-gradient-to-tr from-white/15 via-zinc-400/10 to-transparent blur-3xl pointer-events-none"
      />

      {/* Interactive 3D Floating T-Shirt Showcase */}
      <motion.div
        style={{
          rotateX: stageRotateX,
          rotateY: stageRotateY,
          transformStyle: 'preserve-3d',
        }}
        animate={{
          y: [0, -8, 0],
        }}
        transition={{
          y: { duration: 4.5, repeat: Infinity, ease: 'easeInOut' },
        }}
        className="relative w-[255px] sm:w-[290px] h-[315px] sm:h-[360px]"
      >
        {/* Main Interactive 3D T-Shirt Studio Showcase */}
        <motion.div
          key={`${currentTee.id}-${viewSide}`}
          initial={{ opacity: 0, scale: 0.94, rotateY: -20 }}
          animate={{ opacity: 1, scale: 1, rotateY: 0, z: 24 }}
          transition={{ type: 'spring', stiffness: 180, damping: 20 }}
          onClick={() => onInspectProduct(currentTee)}
          style={{ transformStyle: 'preserve-3d' }}
          className="relative w-full h-full rounded-3xl overflow-hidden shadow-[0_35px_70px_rgba(0,0,0,0.6)] cursor-pointer"
        >
          <GarmentVisual
            silhouette={currentTee.silhouette}
            primaryColor={currentTee.primaryColor}
            secondaryColor={currentTee.secondaryColor}
            accentColor={currentTee.accentColor}
            graphicCode={currentTee.graphicCode}
            view={viewSide}
            gsm={currentTee.gsm}
            showSpecTag={false}
            interactive3D={false}
          />
        </motion.div>

        {/* Floating 3D Product Tag */}
        <motion.div
          animate={{
            z: 52,
            x: 12,
            y: -8,
          }}
          transition={{ type: 'spring', stiffness: 180, damping: 18 }}
          onClick={() => onInspectProduct(currentTee)}
          className="absolute -bottom-3 -right-3 bg-white/95 backdrop-blur-md text-zinc-950 rounded-2xl px-4 py-2.5 shadow-[0_16px_36px_rgba(0,0,0,0.35)] cursor-pointer"
        >
          <div className="flex items-center gap-1.5 text-[10px] font-semibold text-[#E11D48]">
            <Sparkles className="w-3 h-3" />
            <span>{currentTee.gsm} · {currentTee.fit}</span>
          </div>
          <p className="text-xs font-extrabold text-zinc-950 truncate max-w-[175px]">
            {currentTee.name.split('—')[0]}
          </p>
          <p className="text-[11px] font-mono font-bold text-zinc-700">
            {formatLKR(currentTee.price)}
          </p>
        </motion.div>
      </motion.div>

      {/* Bottom Interactive 3D Turntable Controls Dock */}
      <div className="mt-6 z-20 flex flex-wrap items-center justify-center gap-3 bg-zinc-900/90 backdrop-blur-md border border-white/10 px-4 py-2 rounded-full shadow-xl">
        {/* Colorway Switcher Swatches */}
        <div className="flex items-center gap-2 pr-3 border-r border-white/15">
          {featuredTees.map((tee, idx) => (
            <button
              key={tee.id}
              type="button"
              onClick={() => setActiveIndex(idx)}
              className={`w-5 h-5 rounded-full transition-transform cursor-pointer ${
                activeIndex === idx
                  ? 'scale-125 ring-2 ring-white'
                  : 'opacity-70 hover:opacity-100'
              }`}
              style={{ backgroundColor: tee.primaryColor }}
              title={tee.name}
            />
          ))}
        </div>

        {/* 180° Front/Back 3D Flip Button */}
        <button
          type="button"
          onClick={() => setViewSide((prev) => (prev === 'front' ? 'back' : 'front'))}
          className="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-xs font-semibold text-white flex items-center gap-1.5 transition-colors cursor-pointer"
        >
          <Rotate3d className="w-3.5 h-3.5 text-amber-400" />
          <span>{viewSide === 'front' ? 'Rotate 3D Back' : 'Rotate 3D Front'}</span>
        </button>
      </div>
    </div>
  );
}
