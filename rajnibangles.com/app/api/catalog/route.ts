import {NextResponse} from 'next/server';

export const dynamic = 'force-dynamic';

type ApiEnvelope = {data?: unknown};
type SectionResult = {payload?: ApiEnvelope; error?: string};

async function fetchSection(url: string, headers: Record<string, string>): Promise<SectionResult> {
  try {
    const response = await fetch(url, {headers, cache: 'no-store'});
    if (!response.ok) return {error: `Request returned ${response.status}`};
    const payload: unknown = await response.json();
    if (typeof payload !== 'object' || payload === null || !('data' in payload)) {
      return {error: 'Invalid response format'};
    }
    return {payload: payload as ApiEnvelope};
  } catch {
    return {error: 'Request failed'};
  }
}

function rows(section: SectionResult, paginated = false): unknown[] {
  const data = section.payload?.data;
  if (Array.isArray(data)) return data;
  if (paginated && typeof data === 'object' && data !== null && 'data' in data) {
    const items = (data as {data?: unknown}).data;
    return Array.isArray(items) ? items : [];
  }
  return [];
}

export async function GET(request: Request) {
  const api = process.env.CMS_API_URL;
  const id = process.env.CMS_CLIENT_ID;
  const key = process.env.CMS_CLIENT_KEY;
  if (!api || !id || !key) {
    return NextResponse.json({message: 'Catalog service is not configured'}, {status: 503});
  }

  const base = api.replace(/\/$/, '');
  const headers = {'X-Client-Id': id, 'X-Client-Key': key, Accept: 'application/json'};
  const productId = new URL(request.url).searchParams.get('product');

  if (productId) {
    try {
      const response = await fetch(`${base}/api/v1/products/${encodeURIComponent(productId)}`, {headers, cache: 'no-store'});
      if (response.status === 404) return NextResponse.json({message: 'Product not found'}, {status: 404});
      if (!response.ok) return NextResponse.json({message: 'Product service unavailable'}, {status: 502});
      const result = await response.json() as ApiEnvelope;
      return NextResponse.json({product: result.data}, {headers: {'Cache-Control': 'private, no-store'}});
    } catch {
      return NextResponse.json({message: 'Product service unavailable'}, {status: 502});
    }
  }

  const [products, categories, branches, gallery, navigation] = await Promise.all([
    fetchSection(`${base}/api/v1/products?per_page=100`, headers),
    fetchSection(`${base}/api/v1/categories?per_page=100`, headers),
    fetchSection(`${base}/api/v1/branches`, headers),
    fetchSection(`${base}/api/v1/gallery?per_page=100`, headers),
    fetchSection(`${base}/api/v1/navigation`, headers),
  ]);
  const sections: [string, SectionResult][] = [
    ['products', products],
    ['categories', categories],
    ['branches', branches],
    ['gallery', gallery],
    ['navigation', navigation],
  ];
  const errors = sections.flatMap(([section, result]) => result.error ? [{section, message: result.error}] : []);

  return NextResponse.json({
    products: rows(products, true),
    categories: rows(categories, true),
    branches: rows(branches),
    gallery: rows(gallery, true),
    navigation: rows(navigation),
    errors,
  }, {headers: {'Cache-Control': 'private, no-store'}});
}
