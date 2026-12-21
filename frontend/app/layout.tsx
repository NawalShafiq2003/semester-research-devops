import './globals.css';
import type { ReactNode } from 'react';

export const metadata = {
  title: 'Covertype Research Platform',
  description: 'Forest cover type prediction – PHP API + ML service + Next.js UI',
};

export default function RootLayout({ children }: { children: ReactNode }) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
