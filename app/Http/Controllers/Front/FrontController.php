<?php
namespace App\Http\Controllers\Front;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Team;
use Mail;

class FrontController extends Controller
{
	public function xml_sitemap()
	{
			$content = view('front.page.sitemap',
			[
				'pages'=> \App\Models\Page::where('deleted_at', null)->get(),

			]);
			return \Response::make($content, '200')->header('Content-Type', 'text/xml');
	}

	public function pageDetail($permalink)
	{
		$page = \App\Models\Page::where('permalink', $permalink)->firstOrFail();

        $title = $page->meta_title ?? $page->title;
        $meta_description = $page->meta_description ?? '';
        $meta_keyword = $page->meta_keyword ?? '';
        $meta_robot = $page->meta_robot ?? '';
        $image = $page->media ? $page->media->get_attachment_url() : '';

        $data = compact('page', 'title', 'meta_description', 'meta_keyword', 'meta_robot', 'image');

        // Detect by permalink first, fall back to legacy ID matching
        if (in_array($page->permalink, ['contact', 'contact-us']) || $page->id == 38) {
            return view('front.page.contact', $data);
        }


        $viewPath = 'front.page.page-' . $page->id;
        if (!view()->exists($viewPath)) {
            $viewPath = 'front.page.detail';
        }

        return view($viewPath, $data);
	}

    public function aboutACOMS()
    {
        $page = \App\Models\Page::whereIn('permalink', ['about-acoms'])
                    ->orWhere('id', 1)
                    ->firstOrFail();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title,
            'meta_description' => $page->meta_description ?? '',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.about-acoms', $data);
    }

    public function aboutNAOMS()
    {
        $page = \App\Models\Page::whereIn('permalink', ['about-naoms'])
                    ->orWhere('id', 2)
                    ->firstOrFail();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title,
            'meta_description' => $page->meta_description ?? '',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.about-naoms', $data);
    }

    public function contactUs()
    {
        $page = \App\Models\Page::whereIn('permalink', ['contact-us'])
                    ->orWhere('id', 3)
                    ->firstOrFail();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title,
            'meta_description' => $page->meta_description ?? '',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.contact', $data);
    }

    public function registrationDetails(\App\Services\RegistrationFeeCalculator $fees)
    {
        $page = \App\Models\Page::whereIn('permalink', ['registration-details'])
                    ->orWhere('id', 4)
                    ->firstOrFail();

        $currentTier = $fees->tierFor(\Carbon\CarbonImmutable::now());
        $tierKeys    = array_keys(config('registration.tiers'));

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title,
            'meta_description' => $page->meta_description ?? '',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page->media ? $page->media->get_attachment_url() : '',
            // The same fee table and tier logic the registration form and the
            // payment page use, so this page can never quote a different price
            // or a different "currently applicable" tier than they do.
            'categoryFees'     => config('registration.categories'),
            'tierRows'         => $this->tierRows($tierKeys, $currentTier),
            'currentTier'      => $currentTier,
        ];

        return view('front.page.registration-details', $data);
    }

    /**
     * The deadline-strip cards: each tier's label and a human date range,
     * plus which one is in effect today.
     *
     * @param  array<int, string>  $tierKeys  Tier keys in config order (early, regular, late, ...).
     * @return array<string, array{label: string, dateLabel: string, active: bool}>
     */
    private function tierRows(array $tierKeys, string $currentTier): array
    {
        $tiers = config('registration.tiers');
        $rows  = [];

        foreach ($tierKeys as $i => $key) {
            $tier  = $tiers[$key];
            $until = $tier['until'] ?? null;

            if ($until) {
                $dateLabel = 'Up to ' . \Carbon\CarbonImmutable::parse($until)->format('j F Y');
            } else {
                // The last tier has no cut-off of its own; it starts the day
                // after the previous tier's.
                $previousUntil = $i > 0 ? ($tiers[$tierKeys[$i - 1]]['until'] ?? null) : null;
                $dateLabel = $previousUntil
                    ? 'After ' . \Carbon\CarbonImmutable::parse($previousUntil)->format('j F Y')
                    : 'Any time';
            }

            $rows[$key] = [
                'label'     => $tier['label'],
                'dateLabel' => $dateLabel,
                'active'    => $key === $currentTier,
            ];
        }

        return $rows;
    }
    public function abstractSubmit()
    {
        $page = \App\Models\Page::whereIn('permalink', ['abstract-submission'])
                    ->orWhere('id', 5)
                    ->firstOrFail();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title,
            'meta_description' => $page->meta_description ?? '',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.abstract-submission', $data);
    }

    public function abstractStore(Request $request)
    {
        $request->validate([
            'title'            => ['required', 'string', 'max:255', new \App\Rules\NoLinks],
            'authors'          => ['required', 'string', 'max:2000', new \App\Rules\NoLinks],
            'affiliation'      => ['required', 'string', 'max:255', new \App\Rules\NoLinks],
            'presentingAuthor' => ['required', 'string', 'max:255', 'regex:/^[\pL\pM\s.\'\-]+$/u'],
            'email'            => 'required|email|max:255',
            'phone'            => ['required', 'string', 'max:50', 'regex:/^[0-9+()\-\/.,\s]+$/'],
            'designation'      => 'required|string|max:100',
            'category'         => 'required|string|max:255',
            'presType'         => 'required|string|max:100',
            'researchType'     => 'required|string|max:100',
            'presCategory'     => 'required|string|max:50',
            'abstractBody'     => 'required|string',
            'references'       => 'nullable|string',
            'presFile'         => 'nullable|file|mimes:pdf,ppt,pptx,jpg,jpeg|max:51200',
        ], [
            'presentingAuthor.regex' => 'The presenting author name may only contain letters, spaces, dots, apostrophes and hyphens.',
            'phone.regex'    => 'The phone number may only contain digits, spaces and + ( ) - / . , characters.',
            'presFile.mimes' => 'The presentation must be a PDF, PPT, PPTX, or JPEG file.',
            'presFile.max'   => 'The presentation may not be larger than 50 MB.',
        ]);

        $abstract = new \App\Models\AbstractSubmission;
        $abstract->title             = $request->title;
        $abstract->authors           = $request->authors;
        $abstract->affiliation       = $request->affiliation;
        $abstract->presenting_author = $request->presentingAuthor;
        $abstract->email             = $request->email;
        $abstract->phone             = $request->phone;
        $abstract->designation       = $request->designation;
        $abstract->category          = $request->category;
        $abstract->pres_type         = $request->presType;
        $abstract->research_type     = $request->researchType;
        $abstract->pres_category     = $request->presCategory;
        $abstract->abstract_body     = $request->abstractBody;
        $abstract->reference_list    = $request->references;
        $abstract->status            = 'submitted';

        if ($request->hasFile('presFile')) {
            $file      = $request->file('presFile');
            $original  = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $filename  = time() . '_' . \Illuminate\Support\Str::slug(pathinfo($original, PATHINFO_FILENAME)) . '.' . $extension;
            $dir       = 'uploads/abstracts';
            $file->move(public_path($dir), $filename);
            $abstract->file_name = $original;
            $abstract->file_path = $dir . '/' . $filename;
        }

        $abstract->save();

        // Notify the scientific committee, and confirm to the author. A mail
        // failure must never break the submission — the data is already stored.
        try {
            // Notify the scientific committee on both the primary and secondary
            // addresses configured in site settings, falling back to the app's
            // admin address if neither is set.
            $committee = array_values(array_filter([
                config('setting.pemail'),
                config('setting.semail'),
            ]));
            if (empty($committee)) {
                $committee = [config('mail.admin_address')];
            }

            \Illuminate\Support\Facades\Mail::to($committee)
                ->send(new \App\Mail\AbstractSubmitted($abstract));
            if ($abstract->email) {
                \Illuminate\Support\Facades\Mail::to($abstract->email)
                    ->send(new \App\Mail\AbstractConfirmation($abstract));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Abstract email failed: ' . $e->getMessage());
        }

        return redirect()->route('abstract.submission')
            ->with('success', 'Thank you! Your abstract has been submitted successfully and is now under review by the scientific committee.');
    }

    public function venueDetails()
    {
        // The content lives in the view; an admin-created page with this
        // permalink only supplies the SEO meta, so the route works without one.
        $page = \App\Models\Page::where('permalink', 'venue-details')->first();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title ?? 'Venue Details',
            'meta_description' => $page->meta_description ?? 'The 7th ACOMS Trainee Conference 2027 venue: Radisson Hotel Kathmandu, Lazimpat.',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page && $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.venue-details', $data);
    }

    public function accommodation()
    {
        // As with venueDetails(), the content lives in the view; an optional
        // admin page with this permalink only supplies the SEO meta.
        $page = \App\Models\Page::where('permalink', 'accommodation')->first();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title ?? 'Accommodation',
            'meta_description' => $page->meta_description ?? 'Where to stay for the 7th ACOMS Trainee Conference 2027: hotels at and near the venue in Lazimpat, Kathmandu.',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page && $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.accommodation', $data);
    }

    public function travelInfo()
    {
        // As with venueDetails(), the content lives in the view; an optional
        // admin page with this permalink only supplies the SEO meta.
        $page = \App\Models\Page::where('permalink', 'travel-info')->first();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title ?? 'Travel Info',
            'meta_description' => $page->meta_description ?? 'Travel information for the 7th ACOMS Trainee Conference 2027: flights, visas, airport transfers, money, weather and tips for Kathmandu.',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page && $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.travel-info', $data);
    }

    public function organizingCommittee()
    {
        $page = \App\Models\Page::whereIn('permalink', ['organizing-committee'])
                    ->orWhere('id', 6)
                    ->firstOrFail();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title,
            'meta_description' => $page->meta_description ?? '',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page->media ? $page->media->get_attachment_url() : '',
        ];

        return view('front.page.organizing-committee', $data);
    }


    public function registrationForm(\App\Services\RegistrationFeeCalculator $fees)
    {
        $page = \App\Models\Page::whereIn('permalink', ['registration-form'])
                    ->orWhere('id', 7)
                    ->firstOrFail();

        $data = [
            'page'             => $page,
            'title'            => $page->meta_title ?? $page->title,
            'meta_description' => $page->meta_description ?? '',
            'meta_keyword'     => $page->meta_keyword ?? '',
            'meta_robot'       => $page->meta_robot ?? '',
            'image'            => $page->media ? $page->media->get_attachment_url() : '',
            // The current tier's fee per category, straight from
            // config/registration.php, so this moves with the config and the
            // calendar instead of being typed in once and going stale.
            'categoryFees'     => $fees->currentCategoryFees(),
            // Which categories each nationality / membership answer may pick.
            // The form filters its options with this; registrationStore()
            // validates against the same map.
            'categoryEligibility' => config('registration.eligibility'),
        ];

        return view('front.page.registration-form', $data);
    }

    public function registrationStore(Request $request)
    {
        // Choice fields are whitelisted against the exact values the form
        // offers, so a tampered POST can't slip an unpriced category past the
        // fee calculator.
        $categories   = array_keys(config('registration.categories'));
        $designations = ['Resident/Dental Surgeons/Students', 'Consultant/Faculty', 'Accompanying Person'];

        // The form only offers the categories that match the declared
        // nationality and membership, so accept only those — otherwise an
        // international delegate could post a Nepalese rate the form never
        // showed them. An unrecognised pair falls back to the full list and is
        // rejected by the nationality / naomsMember rules instead.
        $eligible = config('registration.eligibility')[$request->input('nationality')][$request->input('naomsMember')]
            ?? $categories;

        $request->validate([
            'date'          => 'nullable|date',
            // Names allow letters (any script), spaces, dots, apostrophes and
            // hyphens only: bots put spam links here so they land in the
            // "Dear <name>" confirmation email sent to their victim's address.
            'fullName'      => ['required', 'string', 'max:255', 'regex:/^[\pL\pM\s.\'\-]+$/u'],
            'email'         => 'required|email|max:255',
            'phone'         => ['required', 'string', 'max:50', 'regex:/^[0-9+()\-\/.,\s]+$/'],
            'designation'   => ['required', \Illuminate\Validation\Rule::in($designations)],
            'workplace'     => ['required', 'string', 'max:255', new \App\Rules\NoLinks],
            // Only Residents / Dental Surgeons / Students attach a recommendation
            // letter from the department head; hidden and optional for everyone else.
            'recommendationLetter' => 'nullable|required_if:designation,Resident/Dental Surgeons/Students|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'nationality'   => ['required', \Illuminate\Validation\Rule::in(['Nepali', 'International'])],
            'naomsMember'   => ['required', \Illuminate\Validation\Rule::in(['Yes', 'No'])],
            'regFor'        => ['required', \Illuminate\Validation\Rule::in(['Conference', 'Conference + Hands-on Course', 'Conference + Master Class', 'Conference + Hands-on Course + Master Class'])],
            'category'      => ['required', \Illuminate\Validation\Rule::in($eligible)],
            'paymentReceipt'=> 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'others'        => ['nullable', 'string', 'max:2000', new \App\Rules\NoLinks],
        ], [
            'fullName.regex'                  => 'The full name may only contain letters, spaces, dots, apostrophes and hyphens.',
            'phone.regex'                     => 'The phone number may only contain digits, spaces and + ( ) - / . , characters.',
            'designation.in'                  => 'Please choose a valid designation.',
            'recommendationLetter.required_if' => 'Please upload the recommendation letter from the department head.',
            'recommendationLetter.mimes'       => 'The recommendation letter must be a JPG, PNG or PDF file.',
            'recommendationLetter.max'         => 'The recommendation letter file may not be larger than 4 MB.',
            'paymentReceipt.mimes' => 'The payment receipt must be a JPG, PNG or PDF file.',
            'paymentReceipt.max'   => 'The payment receipt may not be larger than 4 MB.',
            'category.required'    => 'Please choose the registration category that applies to you.',
            'category.in'          => 'Please choose a registration category that matches the nationality and NAOMS membership you selected.',
        ]);

        $reg = new \App\Models\Registration;
        $reg->reg_date      = $request->date;
        $reg->full_name     = $request->fullName;
        $reg->email         = $request->email;
        $reg->phone         = $request->phone;
        $reg->designation   = $request->designation;
        $reg->workplace     = $request->workplace;
        $reg->nationality   = $request->nationality;
        $reg->naoms_member  = $request->naomsMember;
        $reg->reg_for       = $request->regFor;
        $reg->category      = $request->category;
        $reg->others        = $request->others;
        $reg->status        = 'pending';

        // Handle for the payment page — unguessable, so the link can be emailed
        // and revisited without the delegate signing in.
        $reg->payment_reference = (string) \Illuminate\Support\Str::uuid();
        $reg->payment_status    = \App\Models\Registration::PAYMENT_UNPAID;

        if ($request->hasFile('recommendationLetter')) {
            $stored = $this->storeUpload($request->file('recommendationLetter'), 'uploads/registrations');
            $reg->recommendation_letter_name = $stored['name'];
            $reg->recommendation_letter_path = $stored['path'];
        }
        if ($request->hasFile('paymentReceipt')) {
            $stored = $this->storeUpload($request->file('paymentReceipt'), 'uploads/registrations');
            $reg->receipt_name = $stored['name'];
            $reg->receipt_path = $stored['path'];
        }

        $reg->save();

        // Price the registration so the payment page has an amount to charge.
        // A category with no configured fee must not silently become a free
        // registration, so fall the delegate back to the manual process.
        try {
            $quote = app(\App\Services\RegistrationFeeCalculator::class)->calculate($reg);

            $reg->amount        = $quote['total'];
            $reg->currency      = $quote['currency'];
            $reg->fee_tier      = $quote['tier'];
            $reg->fee_breakdown = $quote['lines'];
            $reg->save();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Registration fee calculation failed: ' . $e->getMessage());

            $this->notifyRegistration($reg);

            return redirect()->route('registration.form')
                ->with('success', 'Thank you! Your registration has been submitted. The organising committee will contact you with payment instructions.');
        }

        $this->notifyRegistration($reg);

        return redirect()->route('registration.payment', $reg->payment_reference);
    }

    /**
     * Notify the committee, and confirm to the registrant. Never let a mail
     * failure break the submission — the data is already safely stored.
     */
    private function notifyRegistration(\App\Models\Registration $reg): void
    {
        try {
            // Notify the organising committee on both the primary and secondary
            // addresses configured in site settings, falling back to the app's
            // admin address if neither is set.
            $committee = array_values(array_filter([
                config('setting.pemail'),
                config('setting.semail'),
            ]));
            if (empty($committee)) {
                $committee = [config('mail.admin_address')];
            }

            \Illuminate\Support\Facades\Mail::to($committee)
                ->send(new \App\Mail\RegistrationSubmitted($reg));
            if ($reg->email) {
                \Illuminate\Support\Facades\Mail::to($reg->email)
                    ->send(new \App\Mail\RegistrationConfirmation($reg));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Registration email failed: ' . $e->getMessage());
        }
    }

    private function storeUpload($file, $dir)
    {
        $original  = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $filename  = time() . '_' . \Illuminate\Support\Str::random(6) . '_' . \Illuminate\Support\Str::slug(pathinfo($original, PATHINFO_FILENAME)) . '.' . $extension;
        $file->move(public_path($dir), $filename);
        return ['name' => $original, 'path' => $dir . '/' . $filename];
    }

}
