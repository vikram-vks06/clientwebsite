import {NextResponse} from 'next/server';

export const dynamic = 'force-dynamic';

export async function GET() {
  const api = process.env.CMS_API_URL?.replace(/\/$/, '');
  const id = process.env.CMS_CLIENT_ID;
  const key = process.env.CMS_CLIENT_KEY;
  if (!api || !id || !key) return NextResponse.json({message: 'Navigation service is not configured'}, {status: 503});
  try {
    const response = await fetch(`${api}/api/v1/navigation`, {headers: {'X-Client-Id': id, 'X-Client-Key': key, Accept: 'application/json'}, cache: 'no-store'});
    return NextResponse.json(await response.json(), {status: response.status, headers: {'Cache-Control': 'private, no-store'}});
  } catch {
    return NextResponse.json({message: 'Navigation service is unavailable'}, {status: 502});
  }
}
