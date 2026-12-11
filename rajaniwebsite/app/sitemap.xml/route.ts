import {NextResponse} from 'next/server';
import {getCmsPages,getHomeCatalog} from '../cms';

export const dynamic='force-dynamic';

const xmlSafe=(value:string)=>value.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&apos;');

export async function GET(request:Request){
  const base=(process.env.NEXT_PUBLIC_SITE_URL||new URL(request.url).origin).replace(/\/$/,'');
  const [pages,catalog]=await Promise.all([getCmsPages(),getHomeCatalog()]);
  const productPage=pages.some(page=>page.slug==='product-detail');
  const urls=[`<url><loc>${xmlSafe(base)}/</loc></url>`,...pages.filter(page=>page.slug!=='index'&&page.slug!=='product-detail').map(page=>`<url><loc>${xmlSafe(base+'/'+encodeURIComponent(page.slug))}</loc><lastmod>${xmlSafe(page.updated_at)}</lastmod></url>`),...(productPage?catalog.products.map(product=>`<url><loc>${xmlSafe(base+'/product-detail?product='+product.id)}</loc></url>`):[])];
  const xml=`<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${urls.join('')}</urlset>`;
  return new NextResponse(xml,{headers:{'Content-Type':'application/xml','Cache-Control':'private, no-store'}});
}
