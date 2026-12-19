import type {Metadata} from 'next';
import {notFound,redirect} from 'next/navigation';
import {getPageLayout,getHomeCatalog,getCmsVideos,getCmsHeroSlides,getCmsReviews,getOtherPageData,getCmsProduct,getSiteSettings} from '../cms';
import HomeSections from '../home-sections';

export const dynamic = 'force-dynamic';

export async function generateMetadata({params,searchParams}:{params:Promise<{slug:string}>;searchParams:Promise<{product?:string}>}):Promise<Metadata>{
  const {slug}=await params;
  if(slug==='index')return {alternates:{canonical:'/'}};
  const page=await getPageLayout(slug);
  if(slug==='product-detail'){const query=await searchParams;const product=await getCmsProduct(query.product||'');if(product)return {title:product.name,description:product.description||page?.seo_description||undefined,alternates:{canonical:`/product-detail?product=${product.id}`}};}
  return page?{title:page.seo_title?{absolute:page.seo_title}:page.title,description:page.seo_description||undefined,alternates:{canonical:`/${slug}`}}:{};
}

export default async function Page({params,searchParams}:{params:Promise<{slug:string}>;searchParams:Promise<{category?:string;product?:string}>}){
  const {slug}=await params;
  const query=await searchParams;
  if(slug==='index')redirect('/');
  const layout=await getPageLayout(slug);
  if(!layout)notFound();
  if(!layout.has_layout)notFound();
  const [catalog,videos,slides,reviews,other,product,settings]=await Promise.all([getHomeCatalog(),getCmsVideos(),getCmsHeroSlides(),getCmsReviews(),getOtherPageData(),getCmsProduct(query.product||''),getSiteSettings()]);
  return <main className="w-full"><h1 className="sr-only">{layout.title}</h1><HomeSections sections={layout.sections} categories={catalog.categories} products={catalog.products} videos={videos} slides={slides} reviews={reviews} branches={other.branches} gallery={other.gallery} product={product} selectedCategory={query.category||''} settings={settings}/></main>;
}
