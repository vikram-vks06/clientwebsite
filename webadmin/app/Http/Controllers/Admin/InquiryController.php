<?php
namespace App\Http\Controllers\Admin;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InquiryController extends ScopedCrudController
{
    protected string $module = 'inquiries';
    protected string $modelClass = Inquiry::class;
    protected array $fields = ['name'=>'text','email'=>'email','phone'=>'text','subject'=>'text','message'=>'textarea','status'=>'status'];
    protected function rules(Request $request, ?string $clientId, bool $update=false): array
    {
        return ['name'=>[$update?'sometimes':'required','string','max:190'],'email'=>'nullable|email|max:190','phone'=>'nullable|string|max:30','subject'=>'nullable|string|max:190','message'=>[$update?'sometimes':'required','string','max:5000'],'status'=>['nullable',Rule::in(['new','contacted','resolved','spam'])]];
    }
}
