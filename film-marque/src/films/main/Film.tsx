import React from 'react';
import { AbsoluteFill, useCurrentFrame } from 'remotion';
import { T } from './scene';
import { Stage } from './Stage';
import { Textes } from './textes';
export const JOINS: { at: number; len: number }[] = [];
export const Film: React.FC = () => {
  const f = useCurrentFrame();
  return (
    <AbsoluteFill>
      <Stage frame={f} />
      <Textes />
    </AbsoluteFill>
  );
};
export const duration = T.end;
