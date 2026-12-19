'use client';
import {useState,type FormEvent} from 'react';
type Props={fields:Record<string,unknown>};
export default function ContactForm({fields}:Props){
 const [message,setMessage]=useState(''),[busy,setBusy]=useState(false);
 const text=(key:string)=>typeof fields[key]==='string'?fields[key] as string:'';
 async function submit(event:FormEvent<HTMLFormElement>){event.preventDefault();const form=event.currentTarget;setBusy(true);setMessage('');try{const response=await fetch('/api/inquiries',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.fromEntries(new FormData(form)))});if(!response.ok)throw new Error();form.reset();setMessage(text('success_message'));}catch{setMessage('Unable to send your message. Please try again.');}finally{setBusy(false)}}
 return <form onSubmit={submit} className="structured-contact-form"><h3>{text('form_title')}</h3><label>{text('name_label')}<input name="name" required maxLength={190}/></label><label>{text('phone_label')}<input name="phone" type="tel" required maxLength={30}/></label><label>{text('email_label')}<input name="email" type="email" maxLength={190}/></label><label>{text('subject_label')}<select name="subject">{Array.isArray(fields.subject_options)&&fields.subject_options.filter((v):v is string=>typeof v==='string').map(v=><option key={v}>{v}</option>)}</select></label><label>{text('message_label')}<textarea name="message" rows={4} required maxLength={5000}/></label><button className="btn-primary" disabled={busy}>{text('button_label')}</button><p role="status">{message}</p></form>;
}
