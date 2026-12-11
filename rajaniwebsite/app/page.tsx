import type {Metadata} from 'next';
import {notFound} from 'next/navigation';
import {getPageLayout,getHomeCatalog,getCmsVideos,getCmsHeroSlides,getCmsReviews} from './cms';
import HomeSections from './home-sections';

export const dynamic = 'force-dynamic';

export async function generateMetadata(): Promise<Metadata> {
  const page = await getPageLayout('index');
  return page ? {title: page.seo_title ? {absolute:page.seo_title} : page.title, description: page.seo_description || undefined, alternates: {canonical: '/'}} : {};
}

export default async function Home() {
  const [page, catalog, videos, slides, reviews] = await Promise.all([getPageLayout('index'),getHomeCatalog(),getCmsVideos(),getCmsHeroSlides(),getCmsReviews()]);
  if (!page || !page.has_layout) notFound();
  return <main className="w-full"><h1 className="sr-only">{page.title}</h1><HomeSections sections={page.sections} categories={catalog.categories} products={catalog.products} videos={videos} slides={slides} reviews={reviews}/></main>;
}




