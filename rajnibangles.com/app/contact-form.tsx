'use client';
import {useState,type FormEvent} from 'react';
type Props={fields:Record<string,unknown>};
export default function ContactForm({fields}:Props){
 const [message,setMessage]=useState(''),[busy,setBusy]=useState(false);
 const text=(key:string)=>typeof fields[key]==='string'?fields[key] as string:'';
 async function submit(event:FormEvent<HTMLFormElement>){event.preventDefault();const form=event.currentTarget;setBusy(true);setMessage('');try{const response=await fetch('/api/inquiries',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.fromEntries(new FormData(form)))});if(!response.ok)throw new Error();form.reset();setMessage(text('success_message'));}catch{setMessage('Unable to send your message. Please try again.');}finally{setBusy(false)}}
 return (
  <form onSubmit={submit} className="structured-contact-form">
   <div className="contact-form-heading">
    <span className="contact-form-icon"><i className="fas fa-paper-plane" aria-hidden="true"/></span>
    <div><p>WE'D LOVE TO HEAR FROM YOU</p><h3>{text('form_title')}</h3></div>
   </div>
   <div className="contact-form-grid">
    <label className="contact-form-field">
     <span className="contact-form-label">{text('name_label')}</span>
     <span className="contact-form-control"><i className="fas fa-user" aria-hidden="true"/><input name="name" required maxLength={120}/></span>
    </label>
    <label className="contact-form-field">
     <span className="contact-form-label">{text('phone_label')}</span>
     <span className="contact-form-control"><i className="fas fa-phone-alt" aria-hidden="true"/><input name="phone" type="tel" required maxLength={30}/></span>
    </label>
    <label className="contact-form-field">
     <span className="contact-form-label">{text('email_label')}</span>
     <span className="contact-form-control"><i className="fas fa-envelope" aria-hidden="true"/><input name="email" type="email" maxLength={190}/></span>
    </label>
    <label className="contact-form-field">
     <span className="contact-form-label">{text('subject_label')}</span>
     <span className="contact-form-control"><i className="fas fa-tag" aria-hidden="true"/><select name="subject">{Array.isArray(fields.subject_options)&&fields.subject_options.filter((v):v is string=>typeof v==='string').map(v=><option key={v}>{v}</option>)}</select></span>
    </label>
    <label className="contact-form-field contact-form-message">
     <span className="contact-form-label">{text('message_label')}</span>
     <span className="contact-form-control contact-form-message-control"><i className="fas fa-comment-dots" aria-hidden="true"/><textarea name="message" rows={3} required maxLength={5000}/></span>
    </label>
   </div>
   <button className="btn-primary contact-form-submit" disabled={busy}>
    <i className={`fas ${busy?'fa-spinner fa-spin':'fa-paper-plane'}`} aria-hidden="true"/>
    {busy?'Sending...':text('button_label')}
   </button>
   {message&&<p className="contact-form-status" role="status">{message}</p>}
  </form>
 );
}
