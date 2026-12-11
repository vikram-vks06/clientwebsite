<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait ImageUploads
{
    protected function imageInputRules(bool $required=false, bool $updating=false): array
    {
        return [
            'image_mode'=>[$required?'required':'nullable','in:link,upload'],
            'image_link'=>[$required?'required_if:image_mode,link':'nullable','nullable','url','max:2048'],
            'image_file'=>[$required&&!$updating?'required_if:image_mode,upload':'nullable','image','mimes:jpg,jpeg,png,webp,gif','max:5120'],
        ];
    }

    protected function storeImageInput(Request $request, array $data, ?Model $record=null): array
    {
        if(!$request->has('image_mode')&&!$request->hasFile('image_file')&&!$request->has('image_link'))return $data;
        $mode=$request->input('image_mode','link');
        $old=$record?->image;
        if($mode==='upload'){
            if($request->hasFile('image_file')){
                $path=$request->file('image_file')->store('images','public');
                if(!$path)throw \Illuminate\Validation\ValidationException::withMessages(['image_file'=>'The image could not be saved. Please try again.']);
                if($old&&$old!==$path&&(int)$record?->image_link_type===2)Storage::disk('public')->delete($old);
                $data['image']=$path;
                $data['image_link_type']=2;
            }elseif($record){
                if ($old && (int) $record->image_link_type !== 2) throw \Illuminate\Validation\ValidationException::withMessages(['image_file'=>'Choose a file to switch to an uploaded image.']);
                $data['image']=$old;
                $data['image_link_type']=$old ? 2 : null;
            }
            else{$data['image']=null; $data['image_link_type']=null;}
        }else{
            $data['image']=$request->input('image_link') ?: null;
            $data['image_link_type']=$data['image'] ? 1 : null;
            if($old&&$old!==$data['image']&&(int)$record?->image_link_type===2)Storage::disk('public')->delete($old);
        }
        unset($data['image_mode'],$data['image_link'],$data['image_file']);
        return $data;
    }

    protected function imagePublicUrl(?string $value): ?string
    {
        if(!$value)return null;
        return preg_match('/^https?:\/\//i',$value)?$value:url(Storage::disk('public')->url($value));
    }
}
