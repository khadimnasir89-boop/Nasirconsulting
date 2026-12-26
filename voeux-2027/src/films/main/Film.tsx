import React from 'react';
import { AbsoluteFill, Audio, staticFile, useCurrentFrame } from 'remotion';
import { Stage } from './Stage';
import { T } from './scene';
import { Texts } from './texts';

// Chaque enchaînement : première image du mouvement et durée.
export const JOINS: { at: number; len: number }[] = [
  { at: 22, len: 24 },
  { at: 61, len: 22 },
  { at: 97, len: 22 },
  { at: 135, len: 24 },
  { at: 206, len: 36 },
  { at: 384, len: 30 },
  { at: 456, len: 34 },
  { at: 528, len: 30 },
  { at: 600, len: 30 },
  { at: 680, len: 22 },
  { at: 738, len: 34 },
  { at: 840, len: 36 },
];
export const Film: React.FC = () => {
  const f = useCurrentFrame();
  return (
    <AbsoluteFill style={{ background: '#fff' }}>
      <Stage frame={f} />
      <Texts />
      <Audio src={staticFile('audio/voeux-2027.m4a')} />
    </AbsoluteFill>
  );
};
export const duration = T.end;
