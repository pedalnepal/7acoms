{{-- Bot trap for public forms; checked by App\Http\Middleware\BlockFormSpam. --}}
<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
  <label for="{{ config('spam.honeypot_field') }}">Leave this field empty</label>
  <input type="text" id="{{ config('spam.honeypot_field') }}" name="{{ config('spam.honeypot_field') }}" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="{{ config('spam.timestamp_field') }}" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}">
