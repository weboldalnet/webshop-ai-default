{{--
    Mentési visszajelzés-sáv. Ha a core admin toastja (AdminSaveFeedback, munkamenet-kulcs: wn_toast) ugyanerről a
    mentésről már szól, a sáv elmarad — különben a zöld sáv és a toast duplán mondaná ugyanazt (2026-11-27).
--}}
@unless(session()->has('wn_toast'))
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa fa-exclamation-circle"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
@endunless
