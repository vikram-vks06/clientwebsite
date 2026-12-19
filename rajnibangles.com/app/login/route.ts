import {NextResponse} from 'next/server';

export function GET() {
  const api = process.env.CMS_API_URL || 'https://webadmin.edobiz.in';
  return NextResponse.redirect(new URL('/login', api), 307);
}
