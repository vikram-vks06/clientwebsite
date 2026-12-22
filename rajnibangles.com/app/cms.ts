export type CmsPage = { id: number; slug: string; title: string; body: string };
export type CmsPageSummary = { slug: string; title: string; updated_at: string };
export type CmsVideo = {id:number;name:string;title:string;description:string|null;video_type:'upload'|'link';video_url:string;sort_order:number};
export type CmsHeroSlide = {id:number;eyebrow:string|null;title:string;highlight:string|null;description:string|null;image_url:string|null;image_alt:string|null;primary_label:string|null;primary_url:string|null;secondary_label:string|null;secondary_url:string|null;sort_order:number};
export type CmsReview = {id:number;name:string;role:string|null;review:string;rating:number;image_url:string|null};
export type PageSection = {id:number;type:string;data:Record<string,unknown>};
export type PageLayout = {title:string;seo_title:string|null;seo_description:string|null;has_layout:boolean;sections:PageSection[]};
export type CmsCategory = {id:number;name:string;description:string|null;image:string|null};
export type CmsProduct = {id:number;name:string;description:string|null;price:string|null;unit:string|null;image:string|null;category_id:number|null;is_featured:boolean};
export type CmsBranch = {id:number;name:string;address:string;phone:string|null;hours:string|null;email:string|null;map_url:string|null};
export type CmsGallery = {id:number;title:string;image:string|null;alt_text:string|null};
export type CmsNavigationItem = {id:number;label:string;url:string;children:CmsNavigationItem[]};
export type SiteSettings = Record<string,string>;

function cmsCredentials() {
  const api = process.env.CMS_API_URL;
  const clientId = process.env.CMS_CLIENT_ID;
  const clientKey = process.env.CMS_CLIENT_KEY;
  if (!api || !clientId || !clientKey) return null;
  return { api: api.replace(/\/$/, ''), headers: { Accept: 'application/json', 'X-Client-Id': clientId, 'X-Client-Key': clientKey } };
}

export async function getCmsPages(): Promise<CmsPageSummary[]> {
  const credentials = cmsCredentials();
  if (!credentials) return [];
  try {
    const response = await fetch(`${credentials.api}/api/v1/pages`, {headers: credentials.headers, cache: 'no-store'});
    if (!response.ok) return [];
    const result = await response.json();
    return result.data ?? [];
  } catch { return []; }
}

export async function getCmsVideos(): Promise<CmsVideo[]> {
  const credentials = cmsCredentials();
  if (!credentials) return [];
  try {
    const response = await fetch(`${credentials.api}/api/v1/videos`, {headers: credentials.headers, cache: 'no-store'});
    if (!response.ok) return [];
    const result = await response.json();
    return Array.isArray(result.data) ? result.data : [];
  } catch { return []; }
}

export async function getCmsHeroSlides(): Promise<CmsHeroSlide[]> {
  const credentials = cmsCredentials();
  if (!credentials) return [];
  try {
    const response = await fetch(`${credentials.api}/api/v1/slides`, {headers: credentials.headers, cache: 'no-store'});
    if (!response.ok) return [];
    const result = await response.json();
    return Array.isArray(result.data) ? result.data : [];
  } catch { return []; }
}

export async function getCmsReviews(): Promise<CmsReview[]> {
  const credentials = cmsCredentials();
  if (!credentials) return [];
  try {
    const response = await fetch(`${credentials.api}/api/v1/reviews`, {headers: credentials.headers, cache: 'no-store'});
    if (!response.ok) return [];
    const result = await response.json();
    return Array.isArray(result.data) ? result.data : [];
  } catch { return []; }
}

export async function getPageLayout(slug:string):Promise<PageLayout|null> {
  const credentials=cmsCredentials();if(!credentials)return null;
  const endpoints=slug==='index'
    ? ['home','page-layout/index']
    : [`page-layout/${encodeURIComponent(slug)}`];
  for(const endpoint of endpoints){
    try {
      const response=await fetch(`${credentials.api}/api/v1/${endpoint}`,{headers:credentials.headers,cache:'no-store'});
      if(endpoint==='home'&&response.status===404)continue;
      if(!response.ok)return null;
      const result=await response.json();
      return result.data??null;
    }catch{return null;}
  }
  return null;
}

export async function getHomeCatalog():Promise<{categories:CmsCategory[];products:CmsProduct[]}> {
  const credentials=cmsCredentials();if(!credentials)return {categories:[],products:[]};
  const get=async(path:string)=>{try{const load=async(page:number)=>{const response=await fetch(`${credentials.api}/api/v1/${path}?per_page=100&page=${page}`,{headers:credentials.headers,cache:'no-store'});if(!response.ok)throw new Error('Catalog request failed');const result=await response.json();return result.data;};const first=await load(1);if(!Array.isArray(first?.data))return [];const items=[...first.data];const last=Number(first.last_page)||1;for(let start=2;start<=last;start+=5){const batch=await Promise.all(Array.from({length:Math.min(5,last-start+1)},(_,index)=>load(start+index)));for(const page of batch){if(!Array.isArray(page?.data))throw new Error('Invalid catalog response');items.push(...page.data);}}return items;}catch{return [];}};
  const [categories,products]=await Promise.all([get('categories'),get('products')]);return {categories,products};
}

export async function getSiteSettings():Promise<SiteSettings> {
 const credentials=cmsCredentials();if(!credentials)return {};
 try{const response=await fetch(`${credentials.api}/api/v1/site-settings`,{headers:credentials.headers,cache:'no-store'});if(!response.ok)return {};const result=await response.json();return result.data??{};}catch{return {};}
}
export async function getCmsNavigation():Promise<CmsNavigationItem[]> {
 const credentials=cmsCredentials();if(!credentials)return [];
 try{const response=await fetch(`${credentials.api}/api/v1/navigation`,{headers:credentials.headers,cache:'no-store'});if(!response.ok)return [];const result=await response.json();return Array.isArray(result.data)?result.data:[];}catch{return [];}
}
export async function getOtherPageData():Promise<{branches:CmsBranch[];gallery:CmsGallery[]}> {
 const credentials=cmsCredentials();if(!credentials)return {branches:[],gallery:[]};
 const get=async(path:string,paginated=false)=>{try{const load=async(page:number)=>{const response=await fetch(`${credentials.api}/api/v1/${path}${paginated?`?per_page=100&page=${page}`:''}`,{headers:credentials.headers,cache:'no-store'});if(!response.ok)throw new Error('Content request failed');return (await response.json()).data;};const first=await load(1);if(Array.isArray(first))return first;if(!Array.isArray(first?.data))return [];const items=[...first.data],last=Number(first.last_page)||1;for(let start=2;start<=last;start+=5){const pages=await Promise.all(Array.from({length:Math.min(5,last-start+1)},(_,i)=>load(start+i)));for(const page of pages){if(!Array.isArray(page?.data))throw new Error('Invalid content response');items.push(...page.data);}}return items;}catch{return [];}};
 const [branches,gallery]=await Promise.all([get('branches'),get('gallery',true)]);return {branches,gallery};
}
export async function getCmsProduct(id:string):Promise<CmsProduct|null> {
 const credentials=cmsCredentials();if(!credentials||!/^\d+$/.test(id))return null;
 try{const response=await fetch(`${credentials.api}/api/v1/products/${encodeURIComponent(id)}`,{headers:credentials.headers,cache:'no-store'});if(!response.ok)return null;const result=await response.json();return result.data??null;}catch{return null;}
}
