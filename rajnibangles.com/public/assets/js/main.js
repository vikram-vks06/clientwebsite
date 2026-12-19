/* Rajni Bangles - Shared JS */

function initializeRajni() {
  // Mobile Menu
  const toggle = document.getElementById('mobileToggle');
  const menu = document.getElementById('mobileMenu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      menu.classList.toggle('open');
      const icon = toggle.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-times');
      }
    });
  }

  // Navbar scroll
  const navbar = document.getElementById('navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 40);
    });
  }

  // Close mobile on link click
  if(menu) menu.addEventListener('click', event => {
    if(event.target.closest('button'))return;
    if(event.target.closest('a')) {
      if (menu) menu.classList.remove('open');
      if (toggle) {
        const icon = toggle.querySelector('i');
        if (icon) {
          icon.classList.add('fa-bars');
          icon.classList.remove('fa-times');
        }
      }
    }
  });

  // Hero Slider
  initHeroSlider();
  loadNavigation();

  // YouTube auto play/pause on scroll
  initVideoAutoPlay();
  initScrollReveal();
  initShortVideoCarousel();
}
let catalogRequest;
const catalogTemplates = new WeakMap();
function getCatalog() {
  if(!catalogRequest){
    catalogRequest=(async()=>{
      let lastError;
      for(let attempt=0;attempt<3;attempt++){
        try{
          const response=await fetch('/api/catalog',{headers:{Accept:'application/json'},cache:'no-store'});
          if(!response.ok)throw new Error(`Catalog request returned ${response.status}`);
          const catalog=await response.json();
          if(!Array.isArray(catalog.errors)||!catalog.errors.some(error=>error.section==='products'||error.section==='categories')||attempt===2)return catalog;
        }catch(error){lastError=error;if(attempt===2)throw error;}
        await new Promise(resolve=>setTimeout(resolve,500*(attempt+1)));
      }
      throw lastError||new Error('Catalog request failed');
    })().finally(()=>{catalogRequest=null;});
  }
  return catalogRequest;
}

async function loadCatalog(options={}) {
  const updateNavigation=options.updateNavigation!==false;
  const productGrids=document.querySelectorAll('[data-cms-products]');
  const categoryGrids=document.querySelectorAll('[data-cms-categories]');
  const branchGrids=document.querySelectorAll('[data-cms-branches]');
  const galleryGrids=document.querySelectorAll('[data-cms-gallery]');
  const rememberTemplates=(grids,selector)=>grids.forEach(grid=>{
    if(!catalogTemplates.has(grid)){
      const template=grid.querySelector(selector);
      if(template)catalogTemplates.set(grid,template.cloneNode(true));
    }
  });
  rememberTemplates(productGrids,'.product-card');
  rememberTemplates(categoryGrids,'.cat-card,.cat-large');
  rememberTemplates(branchGrids,'.branch-card');
  rememberTemplates(galleryGrids,'.gallery-item');
  const desktopNav=document.querySelector('.nav-links');
  const mobileNav=document.getElementById('mobileMenu');
  const detail=document.querySelector('[data-cms-product-detail]');
  const productId=new URLSearchParams(window.location.search).get('product');
  if(!productGrids.length&&!categoryGrids.length&&!branchGrids.length&&!galleryGrids.length&&!detail&&!desktopNav&&!mobileNav)return;
  const filterBar=document.querySelector('.filter-bar');
  const loadingElements=document.querySelectorAll('[data-cms-loading]');
  const finishLoading=()=>loadingElements.forEach(element=>element.removeAttribute('data-cms-loading'));
  const clearCatalogPlaceholders=()=>{
    [...productGrids,...categoryGrids,...branchGrids,...galleryGrids].forEach(grid=>grid.replaceChildren());
    if(updateNavigation&&desktopNav)desktopNav.replaceChildren();
    if(updateNavigation&&mobileNav)mobileNav.replaceChildren();
    if(filterBar)filterBar.replaceChildren();
    if(detail)detail.replaceChildren();
  };
  try {
    const catalog=await getCatalog();
    const products=Array.isArray(catalog.products)?catalog.products:[];
    const categories=Array.isArray(catalog.categories)?catalog.categories:[];
    const branches=Array.isArray(catalog.branches)?catalog.branches:[];
    const gallery=Array.isArray(catalog.gallery)?catalog.gallery:[];
    const navigation=Array.isArray(catalog.navigation)?catalog.navigation:[];
    const errors=Array.isArray(catalog.errors)?catalog.errors:[];
    const sectionFailed=name=>errors.some(error=>error.section===name);
    if(errors.length)console.warn('Some catalog sections could not be loaded.',errors);
    const showEmpty=(grid,message)=>{
      const empty=document.createElement('p');
      empty.className='catalog-empty';
      empty.textContent=message;
      grid.replaceChildren(empty);
    };
    if(updateNavigation)renderNavigation(navigation);
    const productCards=(grid,items)=>{const template=catalogTemplates.get(grid);if(!template)return [];return items.map(product=>{const card=template.cloneNode(true);card.dataset.category=product.category?.slug||'';const image=card.querySelector('.img-wrap img');if(image){image.src=product.image||'';image.alt=product.name||'';image.loading='lazy';}const title=card.querySelector('.body h3');if(title)title.textContent=product.name||'';const price=card.querySelector('.price');if(price)price.textContent=product.price?`${product.price} / ${product.unit||''}`:'';const tags=card.querySelector('.tags');if(tags)tags.textContent=product.unit||'';const link=card.querySelector('.btn-view');if(link)link.href=`/product-detail?product=${encodeURIComponent(product.id)}`;return card;});};
    const selectedCategory=new URLSearchParams(window.location.search).get('category');
    const visibleProducts=selectedCategory?products.filter(product=>String(product.category_id)===selectedCategory):products;
    if(filterBar){
      const all=document.createElement('button');all.type='button';all.className='filter-btn active';all.dataset.filter='all';all.textContent='All';all.onclick=()=>filterProducts('all');
      filterBar.replaceChildren(all,...categories.map(category=>{const button=document.createElement('button');button.type='button';button.className='filter-btn';button.dataset.filter=category.slug;button.textContent=category.name;button.onclick=()=>filterProducts(category.slug);return button;}));
    }
    productGrids.forEach(grid=>{
      const productList=grid.hasAttribute('data-cms-featured')?visibleProducts.filter(product=>product.is_featured):visibleProducts;
      const cards=productCards(grid,productList);
      if(cards.length)grid.replaceChildren(...cards);
      else showEmpty(grid,sectionFailed('products')?'Products could not be loaded. Please try again later.':grid.hasAttribute('data-cms-featured')?'Featured products are coming soon.':'No products are available yet.');
    });
    categoryGrids.forEach(grid=>{const template=catalogTemplates.get(grid);if(!template){grid.replaceChildren();return;}const cards=categories.map(category=>{const card=template.cloneNode(true);card.href=`/products?category=${encodeURIComponent(category.id)}`;const title=card.querySelector('h3');if(title)title.textContent=category.name||'';const description=card.querySelector('p');if(description)description.textContent=category.description||'';if(category.image){let img=card.querySelector('img');const icon=card.querySelector('.cat-icon');if(!img&&icon){img=document.createElement('img');img.className='category-icon-image';icon.append(img);img.addEventListener('load',()=>icon.classList.add('has-image'));img.addEventListener('error',()=>{icon.classList.remove('has-image');img.remove();});}if(img){img.alt=category.name||'';img.loading='lazy';img.src=category.image;}}return card;});if(cards.length)grid.replaceChildren(...cards);else showEmpty(grid,sectionFailed('categories')?'Categories could not be loaded. Please try again later.':'No categories are available yet.');});
    branchGrids.forEach(grid=>{
      const template=catalogTemplates.get(grid);
      if(!template){grid.replaceChildren();return;}
      const cards=branches.map(branch=>{
        const card=template.cloneNode(true);
        const title=card.querySelector('h3');
        if(title)title.textContent=branch.name||'';
        const summary=card.querySelector('p');
        if(summary){if(branch.address)summary.textContent=branch.address;else summary.remove();}
        const details=card.querySelectorAll('li');
        const setDetail=(item,value,iconClass)=>{
          if(!item)return;
          if(!value){item.remove();return;}
          let icon=item.querySelector('i');
          if(!icon)icon=document.createElement('i');
          icon.className=iconClass;
          icon.style.color='var(--gold-500)';
          item.replaceChildren(icon,document.createTextNode(` ${value}`));
        };
        setDetail(details[0],branch.address,'fas fa-map-marker-alt');
        setDetail(details[1],branch.phone,'fas fa-phone');
        setDetail(details[2],branch.hours,'fas fa-clock');
        if(branch.email){
          const email=document.createElement('li');
          email.style.cssText='display:flex;gap:.5rem;margin-bottom:.5rem';
          setDetail(email,branch.email,'fas fa-envelope');
          card.querySelector('ul')?.append(email);
        }
        const map=card.querySelector('a');
        if(map){
          if(branch.map_url){map.href=branch.map_url;map.target='_blank';map.rel='noopener noreferrer';}
          else map.remove();
        }
        return card;
      });
      if(cards.length)grid.replaceChildren(...cards);else showEmpty(grid,sectionFailed('branches')?'Branches could not be loaded. Please try again later.':'No branches are available yet.');
    });
    galleryGrids.forEach(grid=>{const template=catalogTemplates.get(grid);if(!template){grid.replaceChildren();return;}const cards=gallery.map(item=>{const card=template.cloneNode(true);const image=card.querySelector('img');if(image){image.src=item.image||'';image.alt=item.alt_text||item.title||'';}const caption=card.querySelector('.overlay');if(caption)caption.textContent=item.title||'';return card;});if(cards.length)grid.replaceChildren(...cards);else showEmpty(grid,sectionFailed('gallery')?'Gallery could not be loaded. Please try again later.':'No gallery images are available yet.');});
    if(detail){
      const grid=detail.matches('.detail-grid')?detail:detail.querySelector('.detail-grid');
      let product=productId?products.find(item=>String(item.id)===productId):null;
      if(productId&&!product){const itemResponse=await fetch(`/api/catalog?product=${encodeURIComponent(productId)}`,{headers:{Accept:'application/json'}});if(itemResponse.ok)product=(await itemResponse.json()).product;}
      if(grid&&product){
        const image=grid.querySelector('.detail-img img');if(image){image.src=product.image||'';image.alt=product.name||'';}
        const info=grid.querySelector('.detail-info');
        const title=info?.querySelector('h1');if(title)title.textContent=product.name||'';
        const price=info?.querySelector('.price');if(price)price.textContent=product.price?`${product.price} / ${product.unit||''}`:'';
        const description=info?.querySelector('p');if(description)description.textContent=product.description||'';
      }else if(grid)showEmpty(grid,productId?'Product could not be loaded. Please try again later.':'Select a product to view its details.');
    }
    finishLoading();
  }catch(error){clearCatalogPlaceholders();finishLoading();console.warn('Live catalog unavailable.',error);}
}

function renderNavigation(items) {
  const desktopNav=document.querySelector('.nav-links');
  const mobileNav=document.getElementById('mobileMenu');
  if(!desktopNav&&!mobileNav)return;
  const makeLink=item=>{const a=document.createElement('a');a.href=item.url||'#';a.textContent=item.label||'';return a;};
  const desktopItems=(nodes,level=1)=>nodes.map(item=>{const li=document.createElement('li');li.append(makeLink(item));if(Array.isArray(item.children)&&item.children.length&&level<3){li.classList.add('has-submenu');const sub=document.createElement('ul');sub.append(...desktopItems(item.children,level+1));li.append(sub);}return li;});
  if(desktopNav)desktopNav.replaceChildren(...desktopItems(items));
  if(mobileNav){
    const mobileItems=(nodes,level=1)=>nodes.map(item=>{const wrap=document.createElement('div');wrap.className=`mobile-nav-item mobile-nav-level-${level}`;const line=document.createElement('div');line.className='mobile-nav-line';line.append(makeLink(item));if(Array.isArray(item.children)&&item.children.length&&level<3){const button=document.createElement('button');button.type='button';button.className='mobile-submenu-toggle';button.setAttribute('aria-label',`Toggle ${item.label} submenu`);button.setAttribute('aria-expanded','false');button.innerHTML='<i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';line.append(button);const children=document.createElement('div');children.className='mobile-submenu';children.hidden=true;children.append(...mobileItems(item.children,level+1));button.addEventListener('click',()=>{const open=button.getAttribute('aria-expanded')==='true';button.setAttribute('aria-expanded',String(!open));children.hidden=open;});wrap.append(line,children);}else wrap.append(line);return wrap;});
    mobileNav.replaceChildren(...mobileItems(items));
    if(mobileNav.dataset.ctaLabel){const cta=document.createElement('a');const url=mobileNav.dataset.ctaUrl||'';cta.href=/^(https?:\/\/|tel:|mailto:|\/(?!\/)|#)/i.test(url)?url:'#';cta.className='btn-full';cta.textContent=mobileNav.dataset.ctaLabel;mobileNav.append(cta);}
  }
}

let navigationRequest;
async function loadNavigation(){
  const desktopNav=document.querySelector('.nav-links');
  const mobileNav=document.getElementById('mobileMenu');
  if(!desktopNav&&!mobileNav)return;
  try{
    if(!navigationRequest){
      navigationRequest=fetch('/api/navigation',{headers:{Accept:'application/json'},cache:'no-store'}).then(response=>{
        if(!response.ok)throw new Error(`Navigation request returned ${response.status}`);
        return response.json();
      }).catch(error=>{navigationRequest=null;throw error;});
    }
    const result=await navigationRequest;
    if(!Array.isArray(result.data))throw new Error('Navigation response is missing its data');
    renderNavigation(result.data);
  }catch(error){console.error('Website navigation could not be loaded from the CMS.',error);}
}
window.addEventListener('rajni:route-change',()=>{loadNavigation();initHeroSlider();initVideoAutoPlay();initScrollReveal();initShortVideoCarousel();});
/* ========== Hero Slider ========== */
let heroSliderCleanup;
function initHeroSlider() {
  if(heroSliderCleanup)heroSliderCleanup();
  heroSliderCleanup=null;
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.hero-dot');
  if (!slides.length) return;

  let current = 0;
  let timer = null;
  const INTERVAL = 5500;

  function goTo(index) {
    slides[current].classList.remove('active');
    if (dots[current]) dots[current].classList.remove('active');
    current = (index + slides.length) % slides.length;
    slides[current].classList.add('active');
    if (dots[current]) dots[current].classList.add('active');
  }

  function next() { goTo(current + 1); }
  function prev() { goTo(current - 1); }

  function startAuto() {
    stopAuto();
    timer = setInterval(next, INTERVAL);
  }
  function stopAuto() {
    if (timer) clearInterval(timer);
  }
  heroSliderCleanup=stopAuto;

  dots.forEach((dot, i) => {
    dot.addEventListener('click', () => {
      goTo(i);
      startAuto();
    });
  });

  const prevBtn = document.querySelector('.hero-arrows .prev');
  const nextBtn = document.querySelector('.hero-arrows .next');
  if (prevBtn) prevBtn.addEventListener('click', () => { prev(); startAuto(); });
  if (nextBtn) nextBtn.addEventListener('click', () => { next(); startAuto(); });

  const slider = document.querySelector('.hero-slider');
  if (slider) {
    slider.addEventListener('mouseenter', stopAuto);
    slider.addEventListener('mouseleave', startAuto);
  }

  startAuto();
}

/* ========== YouTube Play/Pause on Scroll ========== */
function initVideoAutoPlay() {
  const section = document.getElementById('videoSection');
  const iframe = document.getElementById('ytPlayer');
  if (!section || !iframe) return;

  let player = null;

  function loadYTApi() {
    if (window.YT && window.YT.Player) {
      createPlayer();
      return;
    }
    const tag = document.createElement('script');
    tag.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(tag);
    window.onYouTubeIframeAPIReady = createPlayer;
  }

  function createPlayer() {
    try {
      player = new YT.Player('ytPlayer', {
        events: {
          onReady: function () {
            observeVideo();
          }
        }
      });
    } catch (e) {
      console.warn('YT Player init failed', e);
    }
  }

  function observeVideo() {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!player) return;
          try {
            if (entry.isIntersecting && entry.intersectionRatio >= 0.4) {
              if (typeof player.playVideo === 'function') player.playVideo();
            } else {
              if (typeof player.pauseVideo === 'function') player.pauseVideo();
            }
          } catch (err) {}
        });
      },
      { threshold: [0, 0.4, 0.6] }
    );
    observer.observe(section);
  }

  loadYTApi();
  // Safety retry
  setTimeout(() => {
    if (player && typeof player.playVideo === 'function') observeVideo();
  }, 2500);
}

/* ========== Inquiry Modal ========== */
function openInquiry() {
  const modal = document.getElementById('inquiryModal');
  if (modal) {
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
}

function closeInquiry() {
  const modal = document.getElementById('inquiryModal');
  if (modal) {
    modal.classList.remove('open');
    document.body.style.overflow = '';
  }
}

async function submitInquiry(form, closeModal = false) {
  const fields = [...form.querySelectorAll('input, select, textarea')];
  const values = {name:fields[0]?.value||'', phone:fields.find(x=>x.type==='tel')?.value||'', email:fields.find(x=>x.type==='email')?.value||null, subject:fields.find(x=>x.tagName==='SELECT')?.value||'Website inquiry', message:fields.find(x=>x.tagName==='TEXTAREA')?.value||'Please contact me about this inquiry.'};
  try {
    const response = await fetch('/api/inquiries', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(values)});
    if (!response.ok) throw new Error('Unable to send inquiry');
    if(closeModal) closeInquiry();
    showToast('Inquiry submitted successfully! We will contact you soon.');
    form.reset();
  } catch (error) { showToast('We could not send your message. Please call +91 80476 60127.'); }
}
function handleInquiry(e) { e.preventDefault(); submitInquiry(e.target, true); }
function handleContact(e) { e.preventDefault(); submitInquiry(e.target, false); }
function showToast(msg) {
  const toast = document.getElementById('toast');
  if (!toast) return;
  const msgEl = document.getElementById('toastMsg');
  if (msgEl) msgEl.textContent = msg;
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 3500);
}

document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) closeInquiry();
});

/* ========== Product Filter ========== */
function filterProducts(category) {
  const cards = document.querySelectorAll('.product-card');
  const buttons = document.querySelectorAll('.filter-btn');

  buttons.forEach(btn => {
    btn.classList.remove('active');
    if (btn.dataset.filter === category) btn.classList.add('active');
  });

  cards.forEach(card => {
    if (category === 'all' || card.dataset.category === category) {
      card.style.display = '';
    } else {
      card.style.display = 'none';
    }
  });
}








/* ========== Scroll reveal animation ========== */
function initScrollReveal() {
  const items = document.querySelectorAll('main section, main section .section-header, main section .about-grid > *, main section .grid-2 > *, main section .grid-3 > *, main section .grid-4 > *, main section .feature-box, main section .team-card, main section .product-card, main section .cat-card, main section .branch-card, main section .gallery-item, main section .short-video-card');
  if (!items.length) return;
  items.forEach((item,index)=>{item.classList.add('scroll-reveal');item.style.setProperty('--reveal-delay',`${Math.min(index%6,5)*75}ms`)});
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { items.forEach(item=>item.classList.add('is-visible')); return; }
  const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('is-visible');observer.unobserve(entry.target)}}),{threshold:.12,rootMargin:'0px 0px -35px 0px'});
  items.forEach(item=>observer.observe(item));
}

/* ========== Tap to play, swipe and scale the selected short ========== */
function initShortVideoCarousel() {
  const section=document.getElementById('shortVideos');
  if(!section)return;
  const viewport=section.querySelector('.shorts-viewport');
  const cards=[...section.querySelectorAll('[data-short-card]')];
  if(!viewport||!cards.length)return;
  let active=0;
  const setActive=(index,scroll=false)=>{
    active=(index+cards.length)%cards.length;
    cards.forEach((card,i)=>card.classList.toggle('is-active',i===active));
    if(scroll)cards[active].scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});
  };
  setActive(active,false);
  section.addEventListener('click',event=>{
    const card=event.target.closest('[data-short-card]');
    if(!card)return;
    const index=cards.indexOf(card);setActive(index,true);
    const button=card.querySelector('[data-short-play]');
    if(!button||card.dataset.playing==='true')return;
    card.dataset.playing='true';
    const source=button.dataset.playerSrc;
    if(!source)return;
    if(button.dataset.playerKind==='file'){
      const video=document.createElement('video');video.src=source;video.controls=true;video.autoplay=true;video.playsInline=true;video.setAttribute('aria-label','Short video player');
      card.querySelector('.short-video-frame').replaceChildren(video);
    }else{
      const iframe=document.createElement('iframe');iframe.src=source;iframe.title=card.querySelector('h3')?.textContent||'Short video';iframe.allow='autoplay; encrypted-media; picture-in-picture';iframe.allowFullscreen=true;
      card.querySelector('.short-video-frame').replaceChildren(iframe);
    }
  });
  section.querySelector('[data-short-prev]')?.addEventListener('click',()=>setActive(active-1,true));
  section.querySelector('[data-short-next]')?.addEventListener('click',()=>setActive(active+1,true));
  let scrollTick=false;
  viewport.addEventListener('scroll',()=>{
    if(scrollTick)return;scrollTick=true;
    requestAnimationFrame(()=>{scrollTick=false;const center=viewport.getBoundingClientRect().left+viewport.clientWidth/2;let nearest=active,distance=Infinity;cards.forEach((card,i)=>{const box=card.getBoundingClientRect();const d=Math.abs(box.left+box.width/2-center);if(d<distance){distance=d;nearest=i}});setActive(nearest)});
  },{passive:true});
}

// Run after the shared slider and request state has been initialized.
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeRajni);
else initializeRajni();

