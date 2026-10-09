<x-layout title="Online Admission Application — myMMSC Portal" body-class="font-body">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@600;700;800;900&family=Source+Sans+3:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </x-slot:head>

    {{-- Server state is handed to Alpine through a factory function, never inline in an
         x-data attribute — the JSON helper's own quote delimiters would break the attribute. --}}
    <script>
        window.__admission = {
            identity: @json($identity),
            application: @json($application),
            options: @json($options),
            googleConfigured: @json($googleConfigured),
            urls: {
                googleRedirect: @json(route('admission.google.redirect')),
                step: @json(route('admission.step')),
                documents: @json(route('admission.documents.upload')),
                toFollow: @json(route('admission.documents.to-follow')),
                affidavit: @json(route('admission.documents.affidavit')),
                submit: @json(route('admission.submit')),
                track: @json(route('admission.track')),
                reactivationLookup: @json(route('reactivation.lookup')),
            },
        };

        function applyNowData() {
            const boot = window.__admission;
            const app = boot.application;

            const blankFields = {
                filler_type: '', grade_level: '', shs_track: '', shs_strand: '', applicant_type: '',
                prev_school_name: '', prev_school_type: '', last_grade_completed: '',
                school_year_completed: '', school_year_completed_other: '', lrn: '', transfer_reason: '',
                voucher_status: 'no', voucher_type: '',
                first_name: '', middle_name: '', no_middle_name: false, last_name: '', suffix: '',
                date_of_birth: '', gender: '', place_of_birth: '', nationality: 'Filipino',
                religion: '', mother_tongue: '', ip_ethnic_group: '',
                address_street: '', address_barangay: '', address_city: '', address_province: '',
                address_zip: '', telephone_no: '',
                has_sibling: false, siblings: [{ name: '', grade: '' }],
                father_name: '', father_occupation: '', father_mobile: '',
                mother_name: '', mother_occupation: '', mother_mobile: '',
                guardian_name: '', guardian_relation: '', guardian_email: '', guardian_mobile: '',
            };

            // null/undefined from the DB would break x-model bindings, so coerce them away.
            const fields = { ...blankFields };
            if (app) {
                for (const [key, value] of Object.entries(app.fields || {})) {
                    if (value !== null && value !== undefined) fields[key] = value;
                }
            }
            if (!fields.guardian_email && boot.identity) fields.guardian_email = boot.identity.email;
            if (!fields.siblings || !fields.siblings.length) fields.siblings = [{ name: '', grade: '' }];

            const NATIONALITIES = boot.options.nationalities;
            const MOTHER_TONGUES = boot.options.motherTongues;
            const KNOWN_RELIGIONS = boot.options.religions;
            const hasKnownReligion = KNOWN_RELIGIONS.includes(fields.religion);

            const PROGRAM_FIELDS = ['grade_level', 'applicant_type', 'prev_school_name', 'school_year_completed', 'school_year_completed_other', 'prev_school_type', 'last_grade_completed', 'shs_track', 'shs_strand', 'voucher_type', 'lrn'];
            const PERSONAL_FIELDS = ['first_name', 'middle_name', 'last_name', 'date_of_birth', 'gender', 'place_of_birth', 'nationality', 'address_street', 'address_barangay', 'address_province', 'address_city', 'address_zip', 'telephone_no', 'guardian_name', 'guardian_relation', 'guardian_email', 'guardian_mobile', 'siblings'];
            const ADDRESS_FIELDS = ['address_street', 'address_barangay', 'address_city', 'address_province', 'address_zip', 'telephone_no'];
            const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            // Resolved up-front rather than in init() so the correct gate paints first.
            const isReturningLink = window.location.hash === '#returning';
            const initialGate = isReturningLink
                ? 'ba'
                : (!boot.identity ? 'login' : (fields.filler_type ? 'form' : 'intake'));

            return {
                identity: boot.identity,
                googleConfigured: boot.googleConfigured,
                urls: boot.urls,
                options: boot.options,

                f: fields,
                autoPublicJhsVoucherApplied: false,
                religionChoice: hasKnownReligion ? fields.religion : (fields.religion ? 'other' : ''),
                customReligion: hasKnownReligion ? '' : fields.religion,
                motherTongueChoice: MOTHER_TONGUES.includes(fields.mother_tongue) ? fields.mother_tongue : (fields.mother_tongue ? 'Other' : ''),
                customMotherTongue: MOTHER_TONGUES.includes(fields.mother_tongue) ? '' : fields.mother_tongue,
                docs: (app && app.documents) || [],
                referenceCode: (app && app.reference_code) || '',
                submitted: !!(app && app.submitted_at),
                provisional: !!(app && app.provisional),
                review: { status: null, label: null, color: null, onsite: null, remarks: null, rejection: null, expires: null },

                // "Mark as To Follow" opens a request, not a shortcut: MMSC
                // needs the reason before the Registrar can decide on it.
                tfModal: null,
                tfReasonChoice: '',
                tfReasonOther: '',
                tfReasons: [
                    'Previous school has not released the document yet',
                    'Document is still being processed',
                    'Other',
                ],

                // Access gate: login -> intake -> form. The Balik-Aral ('ba') gate is
                // reached directly via a #returning link and skips Google sign-in.
                gate: initialGate,
                profileMenuOpen: false,
                navigationError: '',
                step: app ? Math.min(app.submitted_at ? 3 : (app.current_step || 0), 3) : 0,
                saving: false,
                errors: {},
                addressTouched: {},
                touchedFields: {},
                errorBanner: '',
                lrnFormatError: false,
                validationAttempted: false,
                // Only true once the applicant has actually tried to leave
                // Document Upload forward — arriving fresh must never show
                // "still required" before they've touched anything.
                docsAttempted: false,

                nationalityChoice: NATIONALITIES.includes(fields.nationality) ? fields.nationality : (fields.nationality ? 'Other' : 'Filipino'),
                nationalities: NATIONALITIES,

                // Balik-Aral / returning student lookup (still a front-end mockup)
                lookupId: '', lookupDobMonth: '', lookupDobDay: '', lookupDobYear: '',
                returningName: '', returningEmail: '', returningMobile: '', returningBusy: false, returningMessage: '',
                returningVerified: false, reactivationSubmitted: false,
                returningRecord: { name: '', firstEnrolled: '' },

                consent: false,
                refCodeCopied: false,

                months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                days: Array.from({ length: 31 }, (_, i) => i + 1),
                years: Array.from({ length: 60 }, (_, i) => new Date().getFullYear() - i),

                strandNotes: {
                    academic: 'Academic strands prepare students for college degrees in business, sciences, or the humanities.',
                    techvoc: 'TechPro (TVL) strands develop job-ready skills with TESDA-aligned specializations in ICT, Tourism, Cookery, Industrial Arts, and Bread & Pastry Production.',
                },

                // ---- computed ----
                init() { this.syncPublicJhsVoucher() },
                get schoolYearOptions() { return this.options.schoolYears },
                get schoolYearOtherInvalid() {
                    const value = String(this.f.school_year_completed_other || '').trim().replace(/[–—]/g, '-');
                    const match = value.match(/^SY (\d{4})-(\d{4})$/);
                    return !match || Number(match[2]) !== Number(match[1]) + 1;
                },
                get schoolYearOtherError() {
                    return this.errors.school_year_completed_other?.[0]
                        || (this.schoolYearOtherInvalid
                            ? 'Use the format SY 0000-0000, for example SY 2025-2026.'
                            : '');
                },
                get lastGradeOptions() { return this.options.lastGradesByLevel[this.f.grade_level] || [] },
                get gradeLabels() { return this.options.gradeLevels },
                get trackLabels() { return this.options.shsTracks },
                get applicantLabels() { return this.options.applicantTypes },
                get isSHS() { return this.f.grade_level === 'shs' },
                get strandOptions() { return this.options.shsStrands[this.f.shs_track] || [] },
                get strandLabel() {
                    const found = this.strandOptions.find(o => o.value === this.f.shs_strand);
                    return found ? found.label : '';
                },
                get strandNote() { return this.strandNotes[this.f.shs_track] || '' },
                get showVoucherSection() { return this.f.grade_level === 'jhs' || this.f.grade_level === 'shs' },
                get showVoucherType() { return this.f.voucher_status !== 'no' },
                get selectableVoucherTypes() {
                    return this.options.voucherTypes.filter(type => type !== 'Public JHS Graduate');
                },
                get autoPublicJhsVoucher() {
                    return this.f.grade_level === 'shs'
                        && this.f.applicant_type === 'new'
                        && this.f.prev_school_type === 'Public';
                },
                get isTransferee() { return this.f.applicant_type === 'transferee' },
                get isNewApplicant() { return this.f.applicant_type && this.f.applicant_type !== 'transferee' },
                get lrnError() {
                    const lrn = String(this.f.lrn || '');
                    if (this.lrnFormatError) return 'LRN can contain digits only.';
                    if (lrn.length > 12) return 'LRN must be exactly 12 digits. You entered ' + lrn.length + ' digits.';
                    if (lrn.length > 0 && lrn.length < 12) return 'Enter a valid 12-digit LRN (' + lrn.length + ' of 12 digits).';
                    if (!lrn) return this.errors.lrn?.[0] || 'LRN is required.';
                    return this.errors.lrn?.[0] || '';
                },
                get programValidationErrors() {
                    const errors = [];
                    if (!this.f.grade_level) errors.push('Select a program level.');
                    if (!this.f.applicant_type) errors.push('Select an applicant type.');
                    if (this.f.applicant_type && !String(this.f.prev_school_name || '').trim()) {
                        errors.push(this.isTransferee ? 'Enter the school last attended.' : 'Enter the school graduated from.');
                    }
                    if (this.f.applicant_type && !this.f.school_year_completed) errors.push('Select the last school year.');
                    if (this.f.school_year_completed === 'Other' && this.schoolYearOtherInvalid) {
                        errors.push(this.schoolYearOtherError);
                    }
                    if (this.f.applicant_type && !this.f.prev_school_type) errors.push('Select the school type.');
                    if (this.isTransferee && !this.f.last_grade_completed) errors.push('Select the last grade/level completed.');
                    if (this.isSHS && !this.f.shs_track) errors.push('Select an SHS track.');
                    if (this.isSHS && !this.f.shs_strand) errors.push('Select an SHS strand.');
                    if (this.showVoucherSection && this.f.voucher_status === 'yes' && !this.autoPublicJhsVoucher && !this.f.voucher_type) {
                        errors.push('Select a voucher type.');
                    }
                    if (this.lrnError) errors.push(this.lrnError);
                    return errors;
                },
                get personalValidationErrors() {
                    const errors = [];
                    const required = [
                        ['first_name', 'Enter the first name.'],
                        ['last_name', 'Enter the last name.'],
                        ['date_of_birth', 'Enter the date of birth.'],
                        ['gender', 'Select the gender at birth.'],
                        ['place_of_birth', 'Enter the place of birth.'],
                        ['nationality', 'Select a nationality.'],
                        ['address_street', 'Enter the house no. / street / subdivision.'],
                        ['address_barangay', 'Enter the barangay.'],
                        ['address_city', 'Enter the city / municipality.'],
                        ['address_province', 'Enter the province.'],
                        ['guardian_name', "Enter the guardian's full name."],
                        ['guardian_relation', "Select the guardian's relationship to the student."],
                        ['guardian_email', "Enter the guardian's email address."],
                    ];
                    for (const [field, message] of required) {
                        if (!String(this.f[field] || '').trim()) errors.push(message);
                    }
                    for (const field of ['address_street', 'address_barangay', 'address_zip', 'telephone_no']) {
                        if (this.addressError(field)) errors.push(this.addressError(field));
                    }
                    if (this.f.date_of_birth && this.f.date_of_birth >= new Date().toISOString().slice(0, 10)) {
                        errors.push('Date of birth must be before today.');
                    }
                    if (!this.f.no_middle_name && !String(this.f.middle_name || '').trim()) {
                        errors.push('Enter a middle name or tick "No middle name".');
                    }
                    if (this.f.guardian_email && !EMAIL_PATTERN.test(this.f.guardian_email)) {
                        errors.push('Enter a valid guardian email address.');
                    }
                    const mobile = String(this.f.guardian_mobile || '').replace(/\D/g, '');
                    if (!mobile) errors.push("Enter the guardian's contact number.");
                    else if (mobile.length !== 11) errors.push('Enter a valid 11-digit mobile number.');
                    if (this.f.has_sibling && !(this.f.siblings || []).some(s => String(s.name || '').trim() || String(s.grade || '').trim())) {
                        errors.push('Add at least one sibling, or select "No".');
                    }
                    return errors;
                },
                normalizeErrorMessages(value) {
                    if (Array.isArray(value)) {
                        return value.flatMap(item => this.normalizeErrorMessages(item));
                    }
                    if (typeof value === 'string') {
                        const trimmed = value.trim();
                        return trimmed ? [trimmed] : [];
                    }
                    return [];
                },
                get sanitizedServerErrors() {
                    return Object.values(this.errors || {}).flatMap(value => this.normalizeErrorMessages(value));
                },
                get currentStepErrors() {
                    let errors = this.step === 0
                        ? this.programValidationErrors
                        : this.step === 1
                            ? this.personalValidationErrors
                            : this.step === 2
                                ? (this.missingDocs.length ? ['Upload the remaining required documents: ' + this.missingDocs.map(doc => doc.name).join(', ') + '.'] : [])
                                : this.step === 3 && !this.consent
                                    ? ['Consent to the Data Privacy Terms and Conditions is required.']
                                    : [];
                    errors = [...errors, ...this.sanitizedServerErrors]
                        .filter(message => typeof message === 'string' && message.trim() !== '');
                    return [...new Set(errors)];
                },
                // The network/session banner (errorBanner) is rendered on its own,
                // so this only carries field-level problems.
                get validationSummary() {
                    if (!this.validationAttempted) return [];

                    const messages = (this.step === 2 && !this.docsAttempted) ? [] : [...this.currentStepErrors];
                    if (!messages.length && this.sanitizedServerErrors.length) {
                        messages.push('Please review the highlighted fields before continuing.');
                    }
                    return [...new Set(messages.filter(message => typeof message === 'string' && message.trim() !== ''))];
                },
                get canAdvanceStep() { return this.currentStepErrors.length === 0; },
                get fullName() { return [this.f.first_name, this.f.middle_name, this.f.last_name, this.f.suffix].filter(Boolean).join(' ') },
                get stepHint() { return 'Step ' + (this.step + 1) + ' of 4' },
                get canContinueGate() { return !!this.f.filler_type },
                get canVerify() { return /^\d{12}$/.test(this.lookupId) && !!(this.lookupDobMonth && this.lookupDobDay && this.lookupDobYear && this.returningName.trim() && this.returningEmail && this.returningMobile) },
                get isRecordFoundStep() { return this.returningVerified && !this.reactivationSubmitted },
                get isReactivationSubmitted() { return this.reactivationSubmitted },
                get docList() { return this.docs },
                get uploadedCount() { return this.docs.filter(d => d.file).length },
                // Mirrors AdmissionApplication::missingRequiredDocuments() — a deferral
                // only satisfies a requirement where the document allows one.
                get missingDocs() {
                    return this.docs.filter(d => d.required && !d.file && !(d.to_follow && d.allow_to_follow));
                },
                get guardianLinkedFrom() {
                    if (this.f.guardian_name && this.f.guardian_name === this.f.father_name && this.f.guardian_relation === 'Father') return 'father';
                    if (this.f.guardian_name && this.f.guardian_name === this.f.mother_name && this.f.guardian_relation === 'Mother') return 'mother';
                    return null;
                },
                syncPublicJhsVoucher() {
                    if (this.autoPublicJhsVoucher) {
                        this.f.voucher_status = 'yes';
                        this.f.voucher_type = 'Public JHS Graduate';
                        this.autoPublicJhsVoucherApplied = true;
                    } else {
                        if (this.autoPublicJhsVoucherApplied && this.f.voucher_type === 'Public JHS Graduate') {
                            this.f.voucher_status = 'no';
                            this.f.voucher_type = '';
                        }
                        this.autoPublicJhsVoucherApplied = false;
                    }
                },

                // ---- server plumbing ----
                async post(url, body, options = {}) {
                    this.saving = true;
                    this.errors = {};
                    this.errorBanner = '';

                    const headers = {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    };
                    if (!(body instanceof FormData)) headers['Content-Type'] = 'application/json';

                    try {
                        const res = await fetch(url, {
                            method: options.method || 'POST',
                            headers,
                            body: body instanceof FormData ? body : JSON.stringify(body),
                        });

                        if (res.status === 401) {
                            this.errorBanner = 'Your session expired. Please sign in with Google again.';
                            return null;
                        }

                        const data = await res.json().catch(() => ({}));

                        if (res.status === 422) {
                            this.errors = data.errors || {};
                            this.validationAttempted = true;
                            this.errorBanner = '';
                            const firstField = Object.keys(this.errors)[0];
                            if (firstField) this.focusField(firstField.split('.')[0]);
                            return null;
                        }

                        if (!res.ok) {
                            this.errorBanner = 'We could not complete your request. Please try again.';
                            return null;
                        }

                        if (data.application) this.applyServerState(data.application);
                        return data;
                    } catch (e) {
                        this.errorBanner = 'Network error — check your connection and try again.';
                        return null;
                    } finally {
                        this.saving = false;
                    }
                },

                applyServerState(application) {
                    this.docs = application.documents || [];
                    this.referenceCode = application.reference_code || '';
                    this.submitted = !!application.submitted_at;
                    this.provisional = !!application.provisional;
                    this.review = {
                        status: application.review_status || null,
                        label: application.review_status_label || null,
                        color: application.review_status_color || null,
                        onsite: application.onsite_schedule_label || null,
                        remarks: application.registrar_remarks || null,
                        rejection: application.rejection_reason || null,
                        expires: application.expires_at || null,
                    };
                    for (const [key, value] of Object.entries(application.fields || {})) {
                        if (value !== null && value !== undefined) this.f[key] = value;
                    }
                    if (!this.f.siblings || !this.f.siblings.length) this.f.siblings = [{ name: '', grade: '' }];
                },

                /**
                 * Persist the current step, then advance only if the server accepted it.
                 * Moving forward is gated on the step being complete; going back never is.
                 */
                async saveAndGo(targetStep) {
                    const target = Math.max(0, Math.min(targetStep, 3));

                    // Leaving Documents forward is the only moment "still
                    // required" may appear; leaving it backward clears the
                    // flag so returning later starts fresh again.
                    if (this.step === 2 && target > this.step) {
                        this.docsAttempted = true;
                    } else if (this.step === 2 && target < this.step) {
                        this.docsAttempted = false;
                    }

                    if (target > this.step) {
                        this.validationAttempted = true;
                        if (!this.canAdvanceStep) {
                            this.showCurrentStepErrors();
                            this.focusField(this.firstInvalidField());
                            return;
                        }
                    }

                    const result = await this.post(this.urls.step, { step: this.step, target_step: target, ...this.f });

                    // Rejected: stay put and scroll the error banner into view.
                    if (!result) {
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }

                    this.step = target;
                    this.validationAttempted = false;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                goNext() { this.saveAndGo(this.step + 1) },
                goBack() { this.saveAndGo(this.step - 1) },
                // Forward jumps from the stepper are limited to one step so a
                // step's validation can never be skipped.
                goToStep(n) {
                    if (n === this.step) return;
                    this.saveAndGo(n > this.step ? this.step + 1 : n);
                },
                clearValidationState() {
                    this.errors = {};
                    this.errorBanner = '';
                },
                // Delegated focusout: marks any f.* field as touched when the user leaves it.
                markTouched(e) {
                    const model = e.target?.getAttribute?.('x-model');
                    if (model && model.startsWith('f.')) this.touchedFields[model.slice(2)] = true;
                },
                fieldInvalid(field) {
                    if (ADDRESS_FIELDS.includes(field)) {
                        if (!this.validationAttempted && !this.addressTouched[field] && !this.touchedFields[field] && !this.errors[field]?.length) return false;
                        const required = ['address_street', 'address_barangay', 'address_city', 'address_province'].includes(field);
                        return !!this.errors[field]?.length || !!this.addressError(field) || (required && !String(this.f[field] || '').trim());
                    }
                    if (!this.validationAttempted && !this.touchedFields[field] && !this.errors[field]?.length) return false;
                    if (this.errors[field]?.length) return true;
                    const value = String(this.f[field] || '').trim();
                    if (field === 'lrn') return !!this.lrnError;
                    if (field === 'school_year_completed_other') {
                        return this.f.school_year_completed === 'Other' && this.schoolYearOtherInvalid;
                    }
                    if (this.step === 0) {
                        const invalid = {
                            grade_level: !this.f.grade_level,
                            applicant_type: !this.f.applicant_type,
                            prev_school_name: !!this.f.applicant_type && !value,
                            school_year_completed: !!this.f.applicant_type && !this.f.school_year_completed,
                            prev_school_type: !!this.f.applicant_type && !this.f.prev_school_type,
                            last_grade_completed: this.isTransferee && !this.f.last_grade_completed,
                            shs_track: this.isSHS && !this.f.shs_track,
                            shs_strand: this.isSHS && !this.f.shs_strand,
                            voucher_type: this.showVoucherSection && this.f.voucher_status === 'yes' && !this.autoPublicJhsVoucher && !this.f.voucher_type,
                        };
                        return !!invalid[field];
                    }
                    if (this.step === 1) {
                        const invalid = {
                            first_name: !value,
                            middle_name: !this.f.no_middle_name && !value,
                            last_name: !value,
                            date_of_birth: !value || value >= new Date().toISOString().slice(0, 10),
                            gender: !this.f.gender,
                            place_of_birth: !value,
                            nationality: !value,
                            guardian_name: !value,
                            guardian_relation: !this.f.guardian_relation,
                            guardian_email: !this.f.guardian_email || !EMAIL_PATTERN.test(this.f.guardian_email),
                            guardian_mobile: String(this.f.guardian_mobile || '').replace(/\D/g, '').length !== 11,
                            siblings: this.f.has_sibling && !(this.f.siblings || []).some(s => String(s.name || '').trim() || String(s.grade || '').trim()),
                        };
                        return !!invalid[field];
                    }
                    return false;
                },

                async continueToApplication() {
                    if (!this.canContinueGate) return;
                    const result = await this.post(this.urls.step, { step: -1, filler_type: this.f.filler_type });
                    if (result) this.gate = 'form';
                },

                openApplicationStatus() {
                    if (!this.submitted) {
                        this.navigationError = 'Please complete and submit your application first before viewing your Application Status.';
                        this.profileMenuOpen = false;
                        return;
                    }

                    window.location.href = this.urls.track;
                },

                onReligionChoiceChange() {
                    this.f.religion = this.religionChoice === 'other'
                        ? this.customReligion.trim()
                        : this.religionChoice;
                },
                onMotherTongueChange() {
                    this.f.mother_tongue = this.motherTongueChoice === 'Other'
                        ? this.customMotherTongue.trim()
                        : this.motherTongueChoice;
                },

                // ---- documents ----
                async uploadDocument(docKey, files) {
                    if (!files || !files[0]) return;
                    const form = new FormData();
                    form.append('doc_key', docKey);
                    form.append('file', files[0]);
                    await this.post(this.urls.documents, form);
                },
                async removeUpload(docKey) {
                    await this.post(this.urls.documents, { doc_key: docKey }, { method: 'DELETE' });
                },
                /**
                 * Undoing a deferral needs no explanation, so it posts straight
                 * away; filing one opens the request modal instead.
                 */
                toggleToFollow(doc) {
                    if (doc.to_follow) {
                        this.post(this.urls.toFollow, { doc_key: doc.key });
                        return;
                    }
                    this.tfModal = doc;
                    this.tfReasonChoice = '';
                    this.tfReasonOther = '';
                },
                get tfReason() {
                    return this.tfReasonChoice === 'Other' ? this.tfReasonOther.trim() : this.tfReasonChoice;
                },
                get canSubmitToFollow() { return !!this.tfReason },
                async submitToFollow() {
                    if (!this.canSubmitToFollow) return;
                    const result = await this.post(this.urls.toFollow, {
                        doc_key: this.tfModal.key,
                        reason: this.tfReason,
                    });
                    if (result) this.tfModal = null;
                },

                async uploadAffidavit(docKey, files) {
                    if (!files || !files[0]) return;
                    const form = new FormData();
                    form.append('doc_key', docKey);
                    form.append('file', files[0]);
                    await this.post(this.urls.affidavit, form);
                },

                async submit() {
                    this.validationAttempted = true;
                    if (!this.consent || !this.canAdvanceStep) {
                        this.showCurrentStepErrors();
                        this.focusField(!this.consent ? 'consent' : this.firstInvalidField());
                        return;
                    }
                    const payload = { consent: true, ...this.f };
                    const result = await this.post(this.urls.submit, payload);
                    if (result) window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                // ---- field helpers ----
                addressError(field) {
                    const value = String(this.f[field] || '').trim();
                    if (field === 'address_street') return value.length > 255 ? 'House number / street / subdivision may not exceed 255 characters.' : '';
                    if (field === 'address_barangay') return value.length > 100 ? 'Barangay may not exceed 100 characters.' : '';
                    if (field === 'address_zip' && value && !/^\d{4}$/.test(value)) return 'Zip code must be exactly 4 digits.';
                    if (field === 'telephone_no' && value && !/^\d{1,15}$/.test(value)) return 'Telephone number may contain up to 15 digits only.';
                    return '';
                },
                touchAddress(field) { this.addressTouched[field] = true; },
                firstInvalidField() {
                    if (this.step === 2) return 'documents';
                    if (this.step === 3) return 'consent';
                    const fields = this.step === 0 ? PROGRAM_FIELDS : PERSONAL_FIELDS;
                    return fields.find(field => this.fieldInvalid(field)) || fields[0];
                },
                focusField(field) {
                    const documentField = field === 'documents' || field === 'doc_key' || field === 'file';
                    this.step = PROGRAM_FIELDS.includes(field) ? 0 : (field === 'consent' ? 3 : (documentField ? 2 : 1));
                    this.$nextTick(() => {
                        let target = null;
                        if (documentField) {
                            target = document.querySelector(`[data-document-key="${this.missingDocs[0]?.key || ''}"]`);
                        } else if (field === 'consent') {
                            target = document.getElementById('admission-consent');
                        } else {
                            // Pick the first *visible* match so hidden twins never swallow the focus.
                            target = [...document.querySelectorAll(`[x-model="f.${field}"]`)].find(el => el.getClientRects().length);
                        }
                        if (target) {
                            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            target.focus({ preventScroll: true });
                        }
                    });
                },
                clientFieldMessage(field) {
                    if (this.errors[field]?.[0]) return this.errors[field][0];
                    const messages = {
                        grade_level: 'Select a program level.', applicant_type: 'Select an applicant type.',
                        prev_school_name: this.isTransferee ? 'Enter the school last attended.' : 'Enter the school graduated from.',
                        school_year_completed: 'Select the last school year.', school_year_completed_other: this.schoolYearOtherError,
                        prev_school_type: 'Select the school type.', last_grade_completed: 'Select the last grade/level completed.',
                        shs_track: 'Select an SHS track.', shs_strand: 'Select an SHS strand.', voucher_type: 'Select a voucher type.',
                        lrn: this.lrnError, first_name: 'Enter the first name.', middle_name: 'Enter a middle name or tick "No middle name".',
                        last_name: 'Enter the last name.', date_of_birth: !this.f.date_of_birth ? 'Enter the date of birth.' : 'Date of birth must be before today.', gender: 'Select the gender at birth.',
                        place_of_birth: 'Enter the place of birth.', nationality: 'Select a nationality.',
                        address_street: this.addressError('address_street') || 'Enter the house no. / street / subdivision.',
                        address_barangay: this.addressError('address_barangay') || 'Enter the barangay.',
                        address_city: 'Enter the city / municipality.', address_province: 'Enter a province or region.',
                        address_zip: this.addressError('address_zip'), telephone_no: this.addressError('telephone_no'),
                        guardian_name: "Enter the guardian's full name.", guardian_relation: "Select the guardian's relationship to the student.",
                        guardian_email: !this.f.guardian_email ? "Enter the guardian's email address." : 'Enter a valid guardian email address.',
                        guardian_mobile: String(this.f.guardian_mobile || '').replace(/\D/g, '').length ? 'Enter a valid 11-digit mobile number.' : "Enter the guardian's contact number.",
                        siblings: 'Add at least one sibling, or select "No".',
                    };
                    return messages[field] || 'Complete this field before continuing.';
                },
                showCurrentStepErrors() {
                    document.querySelectorAll('[x-model^="f."]').forEach(field => {
                        const key = field.getAttribute('x-model').slice(2);
                        if (!field.getClientRects().length) return;
                        const invalid = this.fieldInvalid(key);
                        window.MmscFormValidation?.setInvalid(field, invalid ? this.clientFieldMessage(key) : '');
                    });
                    if (this.step === 3) {
                        const consent = document.getElementById('admission-consent');
                        if (consent) window.MmscFormValidation?.setInvalid(consent, this.consent ? '' : 'Consent to the Data Privacy Terms and Conditions is required.');
                    }
                },
                formatMobile(v) {
                    return (v || '').replace(/\D/g, '').slice(0, 11);
                },
                onFatherMobile(e) { this.f.father_mobile = this.formatMobile(e.target.value); e.target.value = this.f.father_mobile },
                onMotherMobile(e) { this.f.mother_mobile = this.formatMobile(e.target.value); e.target.value = this.f.mother_mobile },
                onGuardianMobile(e) { this.f.guardian_mobile = this.formatMobile(e.target.value); e.target.value = this.f.guardian_mobile },
                onNameInput(e, field) {
                    this.f[field] = e.target.value.replace(/[^\p{L}\s.'’-]/gu, '');
                    e.target.value = this.f[field];
                },
                onDigitsInput(e, field, limit = 15) {
                    this.f[field] = e.target.value.replace(/\D/g, '').slice(0, limit);
                    e.target.value = this.f[field];
                },
                onLrnInput(e) {
                    const value = e.target.value;
                    this.lrnFormatError = /[^0-9]/.test(value);
                    this.f.lrn = value.replace(/[^0-9]/g, '').slice(0, 12);
                    e.target.value = this.f.lrn;
                    this.errors.lrn = null;
                },
                onNationalityChange() {
                    this.f.nationality = this.nationalityChoice === 'Other' ? '' : this.nationalityChoice;
                },
                fillGuardianFrom(who) {
                    if (who === 'father') {
                        this.f.guardian_name = this.f.father_name;
                        this.f.guardian_mobile = this.f.father_mobile;
                        this.f.guardian_relation = 'Father';
                    } else if (who === 'mother') {
                        this.f.guardian_name = this.f.mother_name;
                        this.f.guardian_mobile = this.f.mother_mobile;
                        this.f.guardian_relation = 'Mother';
                    } else {
                        this.f.guardian_name = '';
                        this.f.guardian_mobile = '';
                        this.f.guardian_relation = '';
                    }
                },
                addSibling() { this.f.siblings.push({ name: '', grade: '' }) },
                removeSibling(i) { this.f.siblings.splice(i, 1) },

                async verifyReturning() {
                    if (!this.canVerify || this.returningBusy) return;
                    this.returningBusy = true;
                    this.returningMessage = '';
                    const fallback = 'If your record is eligible, your request has been submitted.';
                    try {
                        const birthdate = this.lookupDobYear + '-' + String(this.lookupDobMonth).padStart(2, '0') + '-' + String(this.lookupDobDay).padStart(2, '0');
                        const res = await fetch(this.urls.reactivationLookup, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            },
                            body: JSON.stringify({ lrn: this.lookupId, birthdate, requested_by: this.returningName, email: this.returningEmail, mobile: this.returningMobile }),
                        });
                        const data = await res.json().catch(() => ({}));
                        this.returningMessage = data.message || fallback;
                    } catch (e) {
                        this.returningMessage = fallback;
                    } finally {
                        // The response is deliberately generic so record existence is never revealed.
                        this.reactivationSubmitted = true;
                        this.returningBusy = false;
                    }
                },
                submitReactivation() {},
                toggleConsent() { this.consent = !this.consent },
                copyRefCode() {
                    try { navigator.clipboard.writeText(this.referenceCode); } catch (e) {}
                    this.refCodeCopied = true;
                    setTimeout(() => { this.refCodeCopied = false }, 2000);
                },
            }
        }
    </script>

    <div x-data="applyNowData()" class="flex min-h-screen flex-col bg-[#E1EFF3]">

        <header class="sticky top-0 z-40 flex items-center justify-between gap-3 border-b border-[#e7e4dd] bg-white px-3 py-2.5 sm:px-6 sm:py-3.5">
            <a href="{{ route('school.landing') }}" class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                <x-mmsc-logo class="h-8 w-8 shrink-0 sm:h-9 sm:w-9" />
                <div class="hidden min-w-0 text-left sm:block">
                    <div class="truncate text-[8.5px] font-semibold uppercase tracking-widest text-[#8a95a3] sm:text-[9.5px] sm:tracking-[.12em]">My Messiah School of Cavite</div>
                    <div class="font-serif text-sm font-bold text-[#0D2530] sm:text-[15px]">Online Admissions</div>
                </div>
            </a>

            <div x-show="gate !== 'login' && identity?.email" class="relative">
                <button type="button" @click="profileMenuOpen = !profileMenuOpen" class="flex items-center gap-2 rounded-full border-[1.5px] border-[#e0e2e6] bg-white py-1 pl-1 pr-2.5 sm:gap-2.5 sm:py-1.5 sm:pl-1.5 sm:pr-3.5">
                    <div class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-mmsc-blue text-xs font-bold text-white sm:h-8 sm:w-8 sm:text-[13px]" x-text="(identity?.email || '').slice(0, 2).toUpperCase()"></div>
                    <div class="hidden max-w-[220px] overflow-hidden text-ellipsis whitespace-nowrap text-left text-xs font-bold text-[#334153] sm:block sm:text-[12.5px]" x-text="identity?.email"></div>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" class="flex-none" :style="'transform:' + (profileMenuOpen ? 'rotate(180deg)' : 'rotate(0deg)')"><path d="M6 9l6 6 6-6" stroke="#697585" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
                <div x-show="profileMenuOpen" @click.outside="profileMenuOpen = false" x-transition x-cloak class="absolute right-0 top-[calc(100%+8px)] z-50 flex w-52 flex-col gap-0.5 rounded-xl border border-[#eef1f4] bg-white p-2 shadow-[0_12px_30px_rgba(13,47,82,.18)] sm:w-56">
                    <div class="mb-1 border-b border-[#f0f2f4] px-3 py-2.5 text-xs text-[#8a95a3]">Signed in as<br><strong class="text-[#0D2530]" x-text="identity?.email"></strong></div>
                    <button type="button" @click="openApplicationStatus()" class="rounded-lg px-3 py-2.5 text-left text-[13.5px] text-[#334153] hover:bg-[#f7f9fb]">My Application Status</button>
                    <form method="POST" action="{{ route('admission.logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg px-3 py-2.5 text-left text-[13.5px] text-[#d64545]">Sign Out</button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Shared centered/padded wrapper for the narrow card gates. Hidden
             (not just visually collapsed) once gate === 'form', so its own
             padding can't reintroduce the gutters/top gap the full-width
             progress header below is built to avoid. --}}
        <div class="flex flex-1 items-center justify-center px-6 py-8" x-show="gate !== 'form'">

            {{-- GATE: Google sign-in --}}
            <div x-show="gate === 'login'" class="w-full max-w-[520px]">
                <div class="rounded-[10px] border border-[#e3e7eb] bg-white p-6 sm:p-11">
                    <div class="mb-7.5 text-center">
                        <x-mmsc-logo class="mx-auto mb-3.5 h-11 w-8.5" />
                        <div class="text-[10.5px] font-bold uppercase tracking-[.14em] text-[#8a95a3]">My Messiah School of Cavite</div>
                        <h2 class="mt-2.5 font-serif text-[22px] font-bold text-[#0D2530]">MMSC Online Admissions</h2>
                        <p class="mx-auto mt-3 max-w-[360px] text-[13.5px] leading-relaxed text-[#697585]">Sign in with your Google account to start a new application or continue an existing one.</p>
                    </div>

                    @if ($errors->has('google'))
                        <div class="mb-4 rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-3 text-[13px] font-medium text-red-700">
                            {{ $errors->first('google') }}
                        </div>
                    @endif

                    @if ($googleConfigured)
                        <a href="{{ route('admission.google.redirect') }}" class="flex w-full items-center justify-center gap-2.5 rounded py-4 text-[15px] font-bold text-white" style="background:#0D4C8F">
                            <span class="flex h-5.5 w-5.5 flex-none items-center justify-center rounded-sm bg-white">
                                <svg width="14" height="14" viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z" /><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z" /><path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.282-1.117-.282-1.71s.102-1.17.282-1.71V4.958H.957C.348 6.173 0 7.548 0 9s.348 2.827.957 4.042l3.007-2.332z" /><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.958L3.964 6.29C4.672 4.163 6.656 2.58 9 2.58z" /></svg>
                            </span>
                            Continue with Google
                        </a>
                    @else
                        <div class="rounded-[9px] border border-[#f2d9ad] bg-[#fff4e2] px-4 py-3.5 text-[13px] leading-relaxed text-[#7a5417]">
                            <strong>Google sign-in isn't configured yet.</strong> Set <code>GOOGLE_CLIENT_ID</code> and <code>GOOGLE_CLIENT_SECRET</code> in your <code>.env</code> to enable online admissions.
                        </div>
                    @endif

                    <div class="mt-4 flex flex-col gap-3 text-center text-[12.5px] leading-relaxed text-[#697585]">Already applied? We'll automatically open your saved application and current status.</div>

                    <div class="mt-6 border-t border-[#eef1f4] pt-5 text-center">
                        <div class="text-[12.5px] font-bold text-[#334153]">Need help?</div>
                        <div class="mt-1 text-[12.5px] leading-relaxed text-[#697585]">Questions about admissions? Contact the Registrar's Office at <a href="mailto:admissions@mmsc.edu.ph" class="font-semibold text-mmsc-blue">admissions@mmsc.edu.ph</a> or (046) 000-0000.</div>
                    </div>
                </div>
            </div>

            {{-- GATE: Intake questions --}}
            <div x-show="gate === 'intake'" x-cloak class="w-full max-w-[520px]">
                <div class="flex flex-col gap-6.5 rounded-2xl bg-white p-5 shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-9">
                    <div>
                        <div class="font-serif text-[25px] font-extrabold text-[#0D2530]">Before You Begin</div>
                        <div class="mt-1 text-[15px] text-[#8a95a3]">Signed in as <strong class="text-mmsc-blue" x-text="identity?.email"></strong></div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <div class="text-xs font-bold uppercase tracking-[.04em] text-[#334153]">Who is filling out this form?</div>
                        <label @click="f.filler_type = 'parent'" class="flex cursor-pointer items-center gap-3 rounded-[11px] border-[1.5px] px-4.5 py-4" :class="f.filler_type === 'parent' ? 'border-mmsc-blue bg-[#eaf3fb]' : 'border-[#e0e2e6] bg-white'">
                            <span class="h-4 w-4 flex-none rounded-full border-2" :class="f.filler_type === 'parent' ? 'border-mmsc-blue' : 'border-[#c7cdd6]'" :style="f.filler_type === 'parent' ? 'background:radial-gradient(circle,#0D4C8F 40%,transparent 44%)' : ''"></span>
                            <span class="text-sm text-[#334153]">I am a Parent / Legal Guardian</span>
                        </label>
                        <label @click="f.filler_type = 'student'" class="flex cursor-pointer items-center gap-3 rounded-[11px] border-[1.5px] px-4.5 py-4" :class="f.filler_type === 'student' ? 'border-mmsc-blue bg-[#eaf3fb]' : 'border-[#e0e2e6] bg-white'">
                            <span class="h-4 w-4 flex-none rounded-full border-2" :class="f.filler_type === 'student' ? 'border-mmsc-blue' : 'border-[#c7cdd6]'" :style="f.filler_type === 'student' ? 'background:radial-gradient(circle,#0D4C8F 40%,transparent 44%)' : ''"></span>
                            <span class="text-sm text-[#334153]">I am the Student (For High School / Senior High applicants)</span>
                        </label>
                    </div>

                    <button type="button" @click="continueToApplication()" :disabled="!canContinueGate || saving" class="rounded-[9px] px-6 py-4 text-[15px] font-bold text-white" :class="canContinueGate ? 'cursor-pointer bg-mmsc-blue' : 'cursor-not-allowed bg-[#d8dde3]'">Continue to Application →</button>
                </div>
            </div>

            {{-- GATE: Balik-Aral verification --}}
            <div x-show="gate === 'ba'" x-cloak class="w-full max-w-[520px]">
                <div class="flex flex-col gap-5 rounded-2xl bg-white p-5 shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-8">
                    <a href="{{ route('portal.login') }}" class="flex items-center gap-1.5 text-[13px] font-semibold text-[#697585]">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M19 12H5M12 19l-7-7 7-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Back to Login
                    </a>

                    <div class="flex flex-col gap-1">
                        <div class="font-serif text-xl font-extrabold text-[#0D2530]">Balik-Aral / Returning Student</div>
                        <div class="text-sm text-[#697585]">Verify your existing MMSC record</div>
                    </div>

                    <p class="text-[13.5px] text-[#697585]">Enter your 12-digit DepEd LRN or Old MMSC Student ID with your birthdate to find your existing record.</p>

                    <div x-show="!returningVerified && !reactivationSubmitted" class="flex flex-col gap-4">
                        <div class="flex min-w-0 flex-col gap-1.5">
                            <label class="text-xs font-semibold text-[#334153]">12-digit LRN</label>
                            <input type="text" inputmode="numeric" maxlength="12" autocomplete="off" x-model="lookupId" placeholder="Enter your LRN" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                        </div>
                        <div class="flex min-w-0 flex-col gap-1.5">
                            <label class="text-xs font-semibold text-[#334153]">Birthdate</label>
                            <div class="grid grid-cols-[1.3fr_1fr_1fr] gap-2">
                                <select x-model="lookupDobMonth" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm text-[#334153]">
                                    <option value="">Month</option>
                                    <template x-for="(m, i) in months" :key="i"><option :value="i + 1" x-text="m"></option></template>
                                </select>
                                <select x-model="lookupDobDay" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm text-[#334153]">
                                    <option value="">Day</option>
                                    <template x-for="d in days" :key="d"><option :value="d" x-text="d"></option></template>
                                </select>
                                <select x-model="lookupDobYear" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm text-[#334153]">
                                    <option value="">Year</option>
                                    <template x-for="y in years" :key="y"><option :value="y" x-text="y"></option></template>
                                </select>
                            </div>
                        </div>
                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-[#334153]">Your name<input x-model="returningName" autocomplete="name" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm font-normal"></label>
                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-[#334153]">Current contact email<input type="email" x-model="returningEmail" autocomplete="email" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm font-normal"></label>
                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-[#334153]">Current mobile number<input type="tel" x-model="returningMobile" autocomplete="tel" class="rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm font-normal"></label>
                        <button type="button" @click="verifyReturning()" :disabled="!canVerify || returningBusy" class="rounded-[9px] py-3.5 text-sm font-bold text-white" :class="canVerify ? 'cursor-pointer bg-mmsc-blue' : 'cursor-not-allowed bg-[#d8dde3]'" x-text="returningBusy ? 'Submitting…' : 'Submit Reactivation Request'"></button>
                        <div class="text-center text-[13px] text-[#697585]">Don't know your old Student ID or LRN? <a href="{{ route('school.landing') }}" class="font-bold text-mmsc-blue">Contact the Registrar's Office</a></div>
                        <p class="m-0 text-center text-[12px] leading-relaxed text-[#697585]">If your learner portal already has a return confirmation, use its Re-enrollment screen. If you transferred out of MMSC, <a href="{{ route('apply.now') }}" class="font-bold text-mmsc-blue">apply as a transferee</a>.</p>
                    </div>

                    <div x-show="isRecordFoundStep" x-cloak class="flex flex-col gap-4">
                        <div class="flex items-center gap-2 text-[13px] font-bold text-[#2f9e58]"><span>✓</span><span>Your previous student record was found.</span></div>
                        <div class="flex flex-col gap-2.5 rounded-xl border border-[#e5edf4] bg-[#f5f8fb] p-5">
                            <div class="flex justify-between text-[13.5px]"><span class="text-[#8a95a3]">Name</span><strong class="text-[#0D2530]" x-text="returningRecord.name"></strong></div>
                            <div class="flex justify-between text-[13.5px]"><span class="text-[#8a95a3]">LRN</span><strong class="text-[#0D2530]" x-text="lookupId"></strong></div>
                            <div class="flex justify-between text-[13.5px]"><span class="text-[#8a95a3]">Proposed Grade</span><strong class="text-[#0D2530]" x-text="returningRecord.firstEnrolled"></strong></div>
                        </div>
                        <button type="button" @click="submitReactivation()" class="rounded-[9px] py-3.5 text-[15px] font-bold text-white shadow-[0_4px_10px_rgba(217,154,61,.35)]" style="background:#F29C35">Submit Reactivation Request</button>
                        <p class="text-center text-[12.5px] text-[#8a95a3]">The Registrar's Office will review your request before your account is reactivated.</p>
                    </div>

                    <div x-show="isReactivationSubmitted" x-cloak class="flex flex-col items-center gap-3.5 py-1 text-center">
                        <div class="flex h-13 w-13 items-center justify-center rounded-full bg-[#fdf1de]">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M12 8v5m0 4h.01" stroke="#F29C35" stroke-width="2.2" stroke-linecap="round" /><circle cx="12" cy="12" r="9" stroke="#F29C35" stroke-width="1.8" /></svg>
                        </div>
                        <div class="font-serif text-[19px] font-extrabold text-[#0D2530]">Reactivation Request Submitted</div>
                        <p class="text-[13.5px] leading-relaxed text-[#697585]" x-text="returningMessage"></p>
                        <a href="{{ route('portal.login') }}" class="mt-1.5 w-full rounded-[9px] bg-mmsc-blue py-3 text-center text-sm font-bold text-white">Back to Login</a>
                    </div>
                </div>
            </div>

        </div>

        {{-- GATE: Application form — progress header. Deliberately outside the
             shared wrapper above so it stays edge-to-edge and flush below the
             sticky navbar. --}}
        <div x-show="gate === 'form' && !submitted" x-cloak class="mt-0 w-full max-w-none mx-0 px-0">
            <div class="flex flex-col items-center gap-1.5 px-6 pb-12 pt-14 text-center" style="background:linear-gradient(115deg,#0A2A50 0%,#0D4C8F 55%,#2081C5 100%)">
                <div class="text-[13px] font-bold uppercase tracking-[.15em] text-[#7fc4ee]">My Messiah School of Cavite</div>
                <h1 class="mt-1.5 font-serif text-[32px] font-extrabold text-white">Online Admission Application</h1>
                <p class="mb-7 mt-1.5 text-[15px] text-[#c7d4e3]">Academic Year 2026–2027</p>
                <div class="flex w-full max-w-[640px] items-start">
                    <template x-for="(label, i) in ['Program Selection', 'Personal Info', 'Documents', 'Review & Submit']" :key="i">
                        <div class="flex min-w-0 flex-1 cursor-pointer items-center" @click="goToStep(i)">
                            <div class="flex min-w-0 flex-1 flex-col items-center gap-2 sm:flex-none">
                                <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-sm font-extrabold sm:h-10 sm:w-10 sm:text-[15px]"
                                    :class="i < step ? 'bg-mmsc-orange text-white' : (i === step ? 'bg-white text-mmsc-blue' : 'bg-transparent text-[#c7d4e3] border-[1.5px] border-white/40')"
                                    x-text="i < step ? '✓' : i + 1"></div>
                                <div class="max-w-full text-center text-[10px] font-bold sm:max-w-[90px] sm:text-xs"
                                    :class="i < step ? 'text-[#fbd9ac]' : (i === step ? 'text-white' : 'text-[#8fb0d4] font-semibold')"
                                    x-text="label"></div>
                            </div>
                            <div x-show="i < 3" class="relative top-[-14px] mx-1 h-px w-2 flex-none sm:w-auto sm:flex-1" :class="i < step ? 'bg-mmsc-orange' : 'bg-white/30'"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- GATE: Application form — step content. Centered on its own,
             independent of the full-width header above. --}}
        <div x-show="gate === 'form'" x-cloak data-admission-validation @input="clearValidationState()" @change="clearValidationState()" @focusout="markTouched($event)" class="flex w-full justify-center">
            <div class="mx-auto flex w-full max-w-[760px] flex-col gap-7 px-6 pb-24 pt-10">

                {{-- Network / session problems --}}
                <div x-show="errorBanner" x-cloak role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[13px] font-medium text-red-700" x-text="errorBanner"></div>
                {{-- Field-level problems (the details sit under each field) --}}
                <div x-show="!errorBanner && validationSummary.length" x-cloak role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[13px] font-medium text-red-700">Please review the highlighted fields below before continuing.</div>

                {{-- STEP 1: Program Selection --}}
                <div x-show="step === 0" x-cloak class="flex flex-col gap-5.5">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-mmsc-blue">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M9 4h6a1 1 0 011 1v1h1a2 2 0 012 2v11a2 2 0 01-2 2H7a2 2 0 01-2-2V8a2 2 0 012-2h1V5a1 1 0 011-1z" stroke="#fff" stroke-width="1.6" /><rect x="9" y="3" width="6" height="4" rx="1" stroke="#fff" stroke-width="1.6" /></svg>
                        </div>
                        <div>
                            <div class="font-serif text-[19px] font-extrabold text-[#0D2530]">Program Selection &amp; Education Background</div>
                            <div class="text-sm text-[#697585]">Grade level, applicant type, and subsidy eligibility</div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-5.5 rounded-2xl bg-white p-5 shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-8">

                        <div class="flex flex-col gap-2 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <label class="text-xs font-bold uppercase tracking-[.04em] text-[#334153]">Program Level <span class="text-[#d64545]">*</span></label>
                            <select x-model="f.grade_level" @change="syncPublicJhsVoucher()" :aria-invalid="fieldInvalid('grade_level')" aria-describedby="grade-level-error" :class="fieldInvalid('grade_level') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3.25 text-sm text-[#334153]">
                                <option value="">— Select Program Level —</option>
                                <option value="elem">Elementary (Grade 1)</option>
                                <option value="jhs">Junior High School (Grade 7)</option>
                                <option value="shs">Senior High School (Grade 11)</option>
                            </select>
                            <x-form-error name="grade_level" expression="fieldInvalid('grade_level')" text="clientFieldMessage('grade_level')" />
                            <p class="text-[12.5px] leading-normal text-[#8a95a3]"><strong>Note:</strong> New students apply only to the entry grades (Grade 1, Grade 7, or Grade 11). Applicants entering Grades 2–6, 8–10, or 12 should select <strong>Transferee</strong>.</p>
                        </div>

                        <div x-show="isSHS" x-cloak class="flex flex-col gap-3.5 rounded-[10px] border border-[#e5edf4] bg-[#f5f8fb] p-5">
                            <div>
                                <label class="text-xs font-bold uppercase tracking-[.04em] text-[#334153]">SHS Track &amp; Strand <span class="text-[#d64545]">*</span></label>
                                <p class="mt-1 text-[12.5px] text-[#8a95a3]">Choose one strand under the Academic or TechVoc track offered at My Messiah School of Cavite.</p>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Track <span class="text-[#d64545]">*</span></label>
                                    <select x-model="f.shs_track" @change="f.shs_strand = ''" :aria-invalid="fieldInvalid('shs_track')" aria-describedby="shs-track-error" :class="fieldInvalid('shs_track') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm text-[#334153]">
                                        <option value="">— Select Track —</option>
                                        <option value="academic">Academic Strand</option>
                                        <option value="techvoc">TechPro (TVL)</option>
                                    </select>
                                    <x-form-error name="shs_track" expression="fieldInvalid('shs_track')" text="clientFieldMessage('shs_track')" />
                                </div>
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Strand / Specialization <span class="text-[#d64545]">*</span></label>
                                    <select x-model="f.shs_strand" :disabled="!f.shs_track" :aria-invalid="fieldInvalid('shs_strand')" aria-describedby="shs-strand-error" class="w-full min-w-0 rounded-[9px] border-[1.5px] px-3.5 py-3 text-sm text-[#334153]" :class="fieldInvalid('shs_strand') ? 'border-[#d64545]' : (!f.shs_track ? 'cursor-not-allowed bg-[#eef1f4] border-[#e0e2e6]' : 'bg-white border-[#e0e2e6]')">
                                        <option value="">— Select Strand —</option>
                                        <template x-for="so in strandOptions" :key="so.value"><option :value="so.value" x-text="so.label"></option></template>
                                    </select>
                                    <x-form-error name="shs_strand" expression="fieldInvalid('shs_strand')" text="clientFieldMessage('shs_strand')" />
                                </div>
                            </div>
                            <div x-show="strandNote" x-cloak class="flex items-start gap-2 rounded-lg bg-[#eaf2fa] px-3 py-2.5 text-[12.5px] leading-normal text-mmsc-blue">
                                <span class="font-bold">ⓘ</span><span x-text="strandNote"></span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2.5 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <label class="text-xs font-bold uppercase tracking-[.04em] text-[#334153]">Applicant Type <span class="text-[#d64545]">*</span></label>
                            <div class="grid gap-2.5" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
                                <div @click="f.applicant_type = 'new'; syncPublicJhsVoucher()" :aria-invalid="fieldInvalid('applicant_type')" class="cursor-pointer rounded-[9px] border-[1.5px] p-3.5 text-center" :class="f.applicant_type === 'new' ? 'border-mmsc-blue bg-[#eaf3fb] text-mmsc-blue' : (fieldInvalid('applicant_type') ? 'border-[#d64545] bg-[#fffafa] text-[#334153]' : 'border-[#e0e2e6] bg-white text-[#334153]')">
                                    <div class="text-sm font-bold">New Student</div>
                                </div>
                                <div @click="f.applicant_type = 'transferee'; syncPublicJhsVoucher()" :aria-invalid="fieldInvalid('applicant_type')" class="cursor-pointer rounded-[9px] border-[1.5px] p-3.5 text-center" :class="f.applicant_type === 'transferee' ? 'border-mmsc-blue bg-[#eaf3fb] text-mmsc-blue' : (fieldInvalid('applicant_type') ? 'border-[#d64545] bg-[#fffafa] text-[#334153]' : 'border-[#e0e2e6] bg-white text-[#334153]')">
                                    <div class="text-sm font-bold">Transferee</div>
                                </div>
                            </div>
                            <x-form-error name="applicant_type" expression="fieldInvalid('applicant_type')" text="clientFieldMessage('applicant_type')" />
                        </div>

                        {{-- One shared set of fields for both applicant types; only the
                             labels and the transferee-only rows change. --}}
                        <div x-show="f.applicant_type" x-cloak class="flex flex-col gap-4 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <label class="text-xs font-bold uppercase tracking-[.04em] text-[#334153]">Educational Background</label>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="flex min-w-0 flex-col gap-1.5 sm:col-span-2">
                                    <label class="text-xs font-semibold text-[#334153]"><span x-text="isTransferee ? 'School Last Attended' : 'School Graduated From'"></span> <span class="text-[#d64545]">*</span></label>
                                    <input type="text" placeholder="Full official school name" x-model="f.prev_school_name" :aria-invalid="fieldInvalid('prev_school_name')" aria-describedby="prev-school-name-error" :class="fieldInvalid('prev_school_name') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="prev_school_name" expression="fieldInvalid('prev_school_name')" text="clientFieldMessage('prev_school_name')" />
                                </div>

                                <div x-show="isTransferee" x-cloak class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Last Grade/Level Completed <span class="text-[#d64545]">*</span></label>
                                    <select x-model="f.last_grade_completed" :aria-invalid="fieldInvalid('last_grade_completed')" aria-describedby="last-grade-completed-error" :class="fieldInvalid('last_grade_completed') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                        <option value="">— Select Grade Level —</option>
                                        <template x-for="grade in lastGradeOptions" :key="grade"><option :value="grade" x-text="grade"></option></template>
                                    </select>
                                    <x-form-error name="last_grade_completed" expression="fieldInvalid('last_grade_completed')" text="clientFieldMessage('last_grade_completed')" />
                                </div>

                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]"><span x-text="isTransferee ? 'Last School Year Attended' : 'Last School Year Completed'"></span> <span class="text-[#d64545]">*</span></label>
                                    <select x-model="f.school_year_completed" @change="if (f.school_year_completed !== 'Other') f.school_year_completed_other = ''" :aria-invalid="fieldInvalid('school_year_completed')" aria-describedby="school-year-completed-error" :class="fieldInvalid('school_year_completed') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                        <option value="">— Select —</option>
                                        <template x-for="sy in schoolYearOptions" :key="sy"><option :value="sy" x-text="sy"></option></template>
                                    </select>
                                    <x-form-error name="school_year_completed" expression="fieldInvalid('school_year_completed')" text="clientFieldMessage('school_year_completed')" />
                                </div>

                                <div x-show="f.school_year_completed === 'Other'" x-cloak class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]"><span x-text="isTransferee ? 'Specify Last School Year Attended' : 'Specify School Year Completed'"></span> <span class="text-[#d64545]">*</span></label>
                                    <input type="text" maxlength="30" placeholder="SY 0000-0000" pattern="SY [0-9]{4}[-–—][0-9]{4}" title="Use the format SY 0000-0000, for example SY 2025-2026." x-model="f.school_year_completed_other" :required="f.school_year_completed === 'Other'" :aria-invalid="fieldInvalid('school_year_completed_other')" aria-describedby="school-year-completed-other-error" :class="fieldInvalid('school_year_completed_other') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="school_year_completed_other" expression="fieldInvalid('school_year_completed_other')" text="clientFieldMessage('school_year_completed_other')" />
                                </div>

                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">School Type <span class="text-[#d64545]">*</span></label>
                                    <select x-model="f.prev_school_type" @change="syncPublicJhsVoucher()" :aria-invalid="fieldInvalid('prev_school_type')" aria-describedby="prev-school-type-error" :class="fieldInvalid('prev_school_type') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                        <option value="">— Select —</option>
                                        <option>Public</option><option>Private</option><option>International</option><option>Homeschool</option><option>ALS</option>
                                    </select>
                                    <x-form-error name="prev_school_type" expression="fieldInvalid('prev_school_type')" text="clientFieldMessage('prev_school_type')" />
                                </div>

                                <div class="flex min-w-0 flex-col gap-1.5 sm:col-span-2">
                                    <label class="text-xs font-semibold text-[#334153]">Learner Reference Number (LRN) <span class="text-[#d64545]">*</span></label>
                                    <input type="text" placeholder="12-digit LRN" x-model="f.lrn" @input="onLrnInput($event)" required inputmode="numeric" pattern="[0-9]{12}" minlength="12" maxlength="12" autocomplete="off" :aria-invalid="fieldInvalid('lrn')" aria-describedby="lrn-error" :class="fieldInvalid('lrn') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="lrn" expression="fieldInvalid('lrn')" text="lrnError" />
                                </div>

                                <div x-show="isTransferee" x-cloak class="flex min-w-0 flex-col gap-1.5 sm:col-span-2">
                                    <label class="text-xs font-semibold text-[#334153]">Reason for Transfer <span class="font-medium text-[#8a95a3]">(optional)</span></label>
                                    <select x-model="f.transfer_reason" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                        <option value="">— Select —</option>
                                        <option>Relocation</option><option>School Preference</option><option>Academic Program</option><option>Financial</option><option>Others</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div x-show="showVoucherSection" x-cloak class="flex flex-col gap-2.5 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <label class="text-xs font-bold uppercase tracking-[.04em] text-[#334153]">Subsidy &amp; Voucher Application</label>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-[13px] font-semibold text-[#334153]">Is the student an ESC / QVA Voucher Recipient?</label>
                                <select x-model="f.voucher_status" :disabled="autoPublicJhsVoucher" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm disabled:cursor-not-allowed disabled:bg-[#eef1f4]">
                                    <option value="no">No</option>
                                    <option value="yes">Yes</option>
                                </select>
                            </div>
                            <div x-show="showVoucherType" x-cloak class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-[13px] font-semibold text-[#334153]">Voucher Type / Status</label>
                                <select x-model="f.voucher_type" :disabled="autoPublicJhsVoucher" :aria-invalid="fieldInvalid('voucher_type')" aria-describedby="voucher-type-error" :class="fieldInvalid('voucher_type') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm disabled:cursor-not-allowed disabled:bg-[#eef1f4]">
                                    <option value="">— Select —</option>
                                    <template x-for="type in selectableVoucherTypes" :key="type">
                                        <option :value="type" x-text="type"></option>
                                    </template>
                                </select>
                                <x-form-error name="voucher_type" expression="fieldInvalid('voucher_type')" text="clientFieldMessage('voucher_type')" />
                            </div>
                            <div x-show="autoPublicJhsVoucher" x-cloak class="flex gap-2.5 rounded-[9px] border border-[#bfe0f5] bg-[#eaf3fb] px-4 py-3.5 text-[13px] leading-normal text-mmsc-blue">
                                <span class="font-bold">ⓘ</span><span><strong>Automatically qualified:</strong> Grade 10 completers from public schools are recorded as Public JHS Graduate voucher recipients. No ESC or SHS voucher certificate upload is required.</span>
                            </div>
                            <div x-show="showVoucherType && !autoPublicJhsVoucher" x-cloak class="flex gap-2.5 rounded-[9px] border border-[#bfe0f5] bg-[#eaf3fb] px-4 py-3.5 text-[13px] leading-normal text-mmsc-blue">
                                <span class="font-bold">ⓘ</span><span><strong>Voucher Document Notice:</strong> Submit your original ESC Certificate or SHS Voucher / QVA Certificate onsite at the Registrar's Office during document verification.</span>
                            </div>
                        </div>

                        <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3.5">
                            <div class="hidden w-22.5 flex-none sm:block"></div>
                            <div class="text-center text-[13px] font-semibold text-[#8a95a3] sm:flex-1" x-text="stepHint"></div>
                            <button type="button" @click="goNext()" :disabled="saving || (validationAttempted && !canAdvanceStep)" :class="saving ? 'opacity-60 cursor-wait' : (validationAttempted && !canAdvanceStep ? 'cursor-not-allowed opacity-50' : '')" class="w-full rounded-[9px] px-7.5 py-3.75 text-[15px] font-bold text-white shadow-[0_4px_10px_rgba(13,76,143,.35)] sm:w-auto sm:flex-none" style="background:#0D4C8F">Continue to Personal Information →</button>
                        </div>
                    </div>
                </div>

                {{-- STEP 2: Personal & Family Info --}}
                <div x-show="step === 1" x-cloak class="flex flex-col gap-5.5">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-mmsc-blue">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4" stroke="#fff" stroke-width="1.8" /><path d="M4 20c0-4.4 4.5-6.5 8-6.5s8 2.1 8 6.5" stroke="#fff" stroke-width="1.8" /></svg>
                        </div>
                        <div>
                            <div class="font-serif text-[19px] font-extrabold text-[#0D2530]">Personal &amp; Family Information</div>
                            <div class="text-sm text-[#697585]">Student profile and parent/guardian details</div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-5 rounded-2xl bg-white p-5 shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-8">
                        <div class="flex flex-col gap-1">
                            <div class="font-serif text-base font-bold text-mmsc-blue">Student Personal Information</div>
                            <div class="text-[13px] text-[#8a95a3]">Enter names exactly as they appear on the PSA Birth Certificate.</div>
                        </div>

                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-[4fr_3fr_3fr_2fr]">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">First Name <span class="text-[#d64545]">*</span></label>
                                <input type="text" placeholder="First Name" x-model="f.first_name" @input="onNameInput($event, 'first_name')" :aria-invalid="fieldInvalid('first_name')" aria-describedby="first-name-error" :class="fieldInvalid('first_name') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                <x-form-error name="first_name" expression="fieldInvalid('first_name')" text="clientFieldMessage('first_name')" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Middle Name <span x-show="!f.no_middle_name" class="text-[#d64545]">*</span></label>
                                <input type="text" placeholder="Middle Name" x-model="f.middle_name" @input="onNameInput($event, 'middle_name')" :disabled="f.no_middle_name" :aria-invalid="fieldInvalid('middle_name')" aria-describedby="middle-name-error" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm" :class="fieldInvalid('middle_name') ? 'border-[#d64545]' : (f.no_middle_name ? 'bg-[#eef1f4] text-[#8a95a3]' : '')">
                                <label class="mt-0.5 flex items-center gap-1.5 text-xs text-[#697585]"><input type="checkbox" x-model="f.no_middle_name" @change="if (f.no_middle_name) f.middle_name = ''" class="h-3.5 w-3.5">No middle name</label>
                                <x-form-error name="middle_name" expression="fieldInvalid('middle_name')" text="clientFieldMessage('middle_name')" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Last Name <span class="text-[#d64545]">*</span></label>
                                <input type="text" placeholder="Last Name" x-model="f.last_name" @input="onNameInput($event, 'last_name')" :aria-invalid="fieldInvalid('last_name')" aria-describedby="last-name-error" :class="fieldInvalid('last_name') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                <x-form-error name="last_name" expression="fieldInvalid('last_name')" text="clientFieldMessage('last_name')" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Suffix / Ext.</label>
                                <select x-model="f.suffix" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <option value="">None</option><option>Jr.</option><option>Sr.</option><option>II</option><option>III</option><option>IV</option><option>V</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Date of Birth <span class="text-[#d64545]">*</span></label>
                                <input type="date" x-model="f.date_of_birth" :aria-invalid="fieldInvalid('date_of_birth')" aria-describedby="date-of-birth-error" :class="fieldInvalid('date_of_birth') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                <x-form-error name="date_of_birth" expression="fieldInvalid('date_of_birth')" text="clientFieldMessage('date_of_birth')" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Gender at Birth <span class="text-[#d64545]">*</span></label>
                                <select x-model="f.gender" :aria-invalid="fieldInvalid('gender')" aria-describedby="gender-error" :class="fieldInvalid('gender') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <option value="">— Select —</option><option>Male</option><option>Female</option>
                                </select>
                                <x-form-error name="gender" expression="fieldInvalid('gender')" text="clientFieldMessage('gender')" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Place of Birth <span class="text-[#d64545]">*</span></label>
                                <input type="text" placeholder="e.g. Dasmariñas, Cavite" x-model="f.place_of_birth" :aria-invalid="fieldInvalid('place_of_birth')" aria-describedby="place-of-birth-error" :class="fieldInvalid('place_of_birth') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                <x-form-error name="place_of_birth" expression="fieldInvalid('place_of_birth')" text="clientFieldMessage('place_of_birth')" />
                            </div>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Nationality <span class="text-[#d64545]">*</span></label>
                                <select x-model="nationalityChoice" @change="onNationalityChange()" :aria-invalid="fieldInvalid('nationality')" :class="fieldInvalid('nationality') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm text-[#334153]">
                                    <template x-for="nationality in nationalities" :key="nationality"><option :value="nationality" x-text="nationality"></option></template><option>Other</option>
                                </select>
                                <input x-show="nationalityChoice === 'Other'" x-cloak type="text" placeholder="Please specify" x-model="f.nationality" :aria-invalid="fieldInvalid('nationality')" aria-describedby="nationality-error" :class="fieldInvalid('nationality') ? 'border-[#d64545]' : ''" class="mt-1.5 w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                <x-form-error name="nationality" expression="fieldInvalid('nationality')" text="clientFieldMessage('nationality')" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Religion</label>
                                <select x-model="religionChoice" @change="onReligionChoiceChange()" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <option value="">— Select —</option>
                                    <template x-for="religion in options.religions" :key="religion"><option :value="religion" x-text="religion"></option></template>
                                    <option value="other">Other</option>
                                </select>
                                <input x-show="religionChoice === 'other'" x-cloak type="text" maxlength="60" placeholder="Please specify your religion" x-model="customReligion" @input="f.religion = customReligion.trim()" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                            </div>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">Mother tongue</label>
                                <select x-model="motherTongueChoice" @change="onMotherTongueChange()" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <option value="">— Select —</option><template x-for="tongue in options.motherTongues" :key="tongue"><option :value="tongue" x-text="tongue"></option></template><option>Other</option>
                                </select>
                                <input x-show="motherTongueChoice === 'Other'" x-cloak type="text" maxlength="60" placeholder="Please specify your mother tongue" x-model="customMotherTongue" @input="f.mother_tongue = customMotherTongue.trim()" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                            </div>
                        </div>

                        {{-- DepEd's SF1 School Register asks every learner for their IP
                             (Ethnic Group). Optional, and free text on purpose: the list of
                             recognised groups is long and regional, and a short dropdown
                             would make a family pick "Other" for their own name. --}}
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">IP / Ethnic group <span class="font-normal text-[#7c8896]">(if applicable)</span></label>
                                <input type="text" placeholder="e.g. Aeta, Mangyan" x-model="f.ip_ethnic_group" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <div class="text-[13px] font-bold text-[#0D2530]">Current Home Address <span class="text-[#d64545]">*</span></div>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <label class="text-xs font-semibold text-[#334153]">House No. / Street / Subdivision <span class="text-[#d64545]">*</span></label>
                                <input type="text" maxlength="255" placeholder="e.g. 123 Mabini St., Green Meadows Subd." x-model="f.address_street" @blur="touchAddress('address_street')" :aria-invalid="fieldInvalid('address_street')" aria-describedby="address-street-error" :class="fieldInvalid('address_street') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                <x-form-error name="address_street" expression="fieldInvalid('address_street')" text="clientFieldMessage('address_street')" />
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Barangay <span class="text-[#d64545]">*</span></label>
                                    <input type="text" maxlength="100" placeholder="e.g. Barangay 123, San Isidro" x-model="f.address_barangay" @blur="touchAddress('address_barangay')" :aria-invalid="fieldInvalid('address_barangay')" aria-describedby="address-barangay-error" :class="fieldInvalid('address_barangay') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="address_barangay" expression="fieldInvalid('address_barangay')" text="clientFieldMessage('address_barangay')" />
                                </div>
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Province / Region <span class="text-[#d64545]">*</span></label>
                                    <input type="text" maxlength="120" placeholder="e.g. Cavite or NCR / Metro Manila" x-model="f.address_province" @blur="touchAddress('address_province')" :aria-invalid="fieldInvalid('address_province')" aria-describedby="address-province-error" :class="fieldInvalid('address_province') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="address_province" expression="fieldInvalid('address_province')" text="clientFieldMessage('address_province')" />
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">City / Municipality <span class="text-[#d64545]">*</span></label>
                                    <input type="text" maxlength="120" placeholder="e.g. Dasmariñas" x-model="f.address_city" @blur="touchAddress('address_city')" :aria-invalid="fieldInvalid('address_city')" aria-describedby="address-city-error" :class="fieldInvalid('address_city') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="address_city" expression="fieldInvalid('address_city')" text="clientFieldMessage('address_city')" />
                                </div>
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Zip Code</label>
                                    <input type="text" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="e.g. 0900" x-model="f.address_zip" @input="onDigitsInput($event, 'address_zip', 4)" @blur="touchAddress('address_zip')" :aria-invalid="fieldInvalid('address_zip')" aria-describedby="address-zip-error" :class="fieldInvalid('address_zip') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="address_zip" expression="fieldInvalid('address_zip')" text="clientFieldMessage('address_zip')" />
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5 sm:max-w-[280px]">
                                <label class="text-xs font-semibold text-[#334153]">Telephone No. <span class="font-medium text-[#8a95a3]">(optional)</span></label>
                                <input type="tel" inputmode="numeric" maxlength="15" placeholder="e.g. 0460000000" x-model="f.telephone_no" @input="onDigitsInput($event, 'telephone_no', 15)" @blur="touchAddress('telephone_no')" :aria-invalid="fieldInvalid('telephone_no')" aria-describedby="telephone-no-error" :class="fieldInvalid('telephone_no') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                <x-form-error name="telephone_no" expression="fieldInvalid('telephone_no')" text="clientFieldMessage('telephone_no')" />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3.5 rounded-2xl bg-white p-5 shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-8">
                        <div class="font-serif text-base font-bold text-mmsc-blue">Siblings at MMSC <span class="font-medium text-[13px] text-[#8a95a3]">(Optional)</span></div>
                        <div class="flex min-w-0 flex-col gap-1.5">
                            <label class="text-[13px] font-semibold text-[#334153]">Does the applicant have a sibling currently enrolled at MMSC?</label>
                            <div class="mt-0.5 flex gap-4.5">
                                <label class="flex cursor-pointer items-center gap-1.5 text-sm text-[#334153]"><input type="radio" name="hasSibling" @change="f.has_sibling = false" :checked="!f.has_sibling">No</label>
                                <label class="flex cursor-pointer items-center gap-1.5 text-sm text-[#334153]"><input type="radio" name="hasSibling" @change="f.has_sibling = true" :checked="f.has_sibling">Yes</label>
                            </div>
                        </div>
                        <div x-show="f.has_sibling" x-cloak :aria-invalid="fieldInvalid('siblings')" aria-describedby="siblings-error" class="flex flex-col gap-3.5 pt-1" :class="fieldInvalid('siblings') ? 'rounded-lg border border-[#d64545] bg-[#fffafa] p-3' : ''">
                            <template x-for="(sib, i) in f.siblings" :key="i">
                                <div class="relative grid grid-cols-1 gap-4 rounded-[9px] border border-[#eef1f4] bg-[#f7f9fb] p-3.5 sm:grid-cols-2">
                                    <button type="button" x-show="f.siblings.length > 1" @click="removeSibling(i)" title="Remove sibling" class="absolute right-2.5 top-2.5 flex h-5.5 w-5.5 items-center justify-center rounded-md border border-[#e0e2e6] bg-white text-[13px] text-[#8a95a3]">×</button>
                                    <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Sibling Name</label><input type="text" placeholder="Full name" x-model="sib.name" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                                    <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Current Grade Level</label><input type="text" placeholder="e.g. Grade 8" x-model="sib.grade" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                                </div>
                            </template>
                            <button type="button" @click="addSibling()" class="self-start rounded-lg border-[1.5px] border-dashed border-[#b9c6d6] px-3.5 py-2.25 text-[12.5px] font-bold text-mmsc-blue">+ Add another sibling</button>
                        </div>
                        <x-form-error name="siblings" expression="f.has_sibling && fieldInvalid('siblings')" text="clientFieldMessage('siblings')" />
                    </div>

                    <div class="flex flex-col gap-5 rounded-2xl bg-white p-5 shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-8">
                        <div class="font-serif text-base font-bold text-mmsc-blue">Parent &amp; Guardian Details</div>

                        <div class="flex flex-col gap-3.5 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-[#8a95a3]">Father</div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1.4fr_1fr_1fr]">
                                <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Full Name</label><input type="text" placeholder="Father's Full Name" x-model="f.father_name" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                                <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Occupation</label><input type="text" placeholder="e.g. Accountant" x-model="f.father_occupation" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                                <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Mobile No.</label><input type="tel" inputmode="numeric" maxlength="11" placeholder="09XXXXXXXXX" x-model="f.father_mobile" @input="onFatherMobile($event)" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3.5 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-[#8a95a3]">Mother</div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1.4fr_1fr_1fr]">
                                <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Full Maiden Name</label><input type="text" placeholder="Mother's Maiden Name" x-model="f.mother_name" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                                <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Occupation</label><input type="text" placeholder="e.g. Teacher" x-model="f.mother_occupation" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                                <div class="flex min-w-0 flex-col gap-1.5"><label class="text-xs font-semibold text-[#334153]">Mobile No.</label><input type="tel" inputmode="numeric" maxlength="11" placeholder="09XXXXXXXXX" x-model="f.mother_mobile" @input="onMotherMobile($event)" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm"></div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3.5 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] p-5">
                            <div class="flex flex-wrap items-baseline gap-2">
                                <div class="text-[11px] font-extrabold uppercase tracking-[.08em] text-[#8a95a3]">Primary Guardian</div>
                                <div class="text-xs text-[#8a95a3]">— main contact for billing, report cards, and portal access</div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="fillGuardianFrom('father')" class="rounded-full border-[1.5px] border-[#d5dde6] bg-white px-3.5 py-1.75 text-[12.5px] font-semibold text-[#334153]">Same as Father</button>
                                <button type="button" @click="fillGuardianFrom('mother')" class="rounded-full border-[1.5px] border-[#d5dde6] bg-white px-3.5 py-1.75 text-[12.5px] font-semibold text-[#334153]">Same as Mother</button>
                                <button type="button" @click="fillGuardianFrom('other')" class="rounded-full border-[1.5px] border-[#d5dde6] bg-white px-3.5 py-1.75 text-[12.5px] font-semibold text-[#334153]">Other / Legal Guardian</button>
                            </div>
                            <div x-show="guardianLinkedFrom" x-cloak class="rounded-md bg-[#eaf3fb] px-3 py-2 text-xs text-mmsc-blue">Synced from <span x-text="guardianLinkedFrom === 'father' ? 'Father' : 'Mother'"></span> — edit any field below to customize.</div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Full Name <span class="text-[#d64545]">*</span></label>
                                    <input type="text" placeholder="Guardian's Full Name" x-model="f.guardian_name" :aria-invalid="fieldInvalid('guardian_name')" aria-describedby="guardian-name-error" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm" :class="fieldInvalid('guardian_name') ? 'border-[#d64545]' : (guardianLinkedFrom ? 'bg-[#f7f9fb]' : 'bg-white')">
                                    <x-form-error name="guardian_name" expression="fieldInvalid('guardian_name')" text="clientFieldMessage('guardian_name')" />
                                </div>
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Relationship to Student <span class="text-[#d64545]">*</span></label>
                                    <select x-model="f.guardian_relation" :aria-invalid="fieldInvalid('guardian_relation')" aria-describedby="guardian-relation-error" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm" :class="fieldInvalid('guardian_relation') ? 'border-[#d64545]' : (guardianLinkedFrom ? 'bg-[#f7f9fb]' : 'bg-white')">
                                        <option value="">— Select —</option><option>Mother</option><option>Father</option><option>Grandparent</option><option>Sibling</option><option>Legal Guardian</option><option>Other</option>
                                    </select>
                                    <x-form-error name="guardian_relation" expression="fieldInvalid('guardian_relation')" text="clientFieldMessage('guardian_relation')" />
                                </div>
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Active Email Address <span class="text-[#d64545]">*</span></label>
                                    <input type="email" placeholder="Linked to your Parent Portal" x-model="f.guardian_email" :aria-invalid="fieldInvalid('guardian_email')" aria-describedby="guardian-email-error" :class="fieldInvalid('guardian_email') ? 'border-[#d64545]' : ''" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm">
                                    <x-form-error name="guardian_email" expression="fieldInvalid('guardian_email')" text="clientFieldMessage('guardian_email')" />
                                    <div class="text-[11.5px] text-[#8a95a3]">Auto-filled from your Google sign-in — editable if different.</div>
                                </div>
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#334153]">Primary Contact Number <span class="text-[#d64545]">*</span></label>
                                    <input type="tel" inputmode="numeric" maxlength="11" placeholder="09XXXXXXXXX" x-model="f.guardian_mobile" @input="onGuardianMobile($event)" :aria-invalid="fieldInvalid('guardian_mobile')" aria-describedby="guardian-mobile-error" class="w-full min-w-0 rounded-[9px] border-[1.5px] border-[#e0e2e6] px-3.5 py-3 text-sm" :class="fieldInvalid('guardian_mobile') ? 'border-[#d64545]' : (guardianLinkedFrom ? 'bg-[#f7f9fb]' : 'bg-white')">
                                    <x-form-error name="guardian_mobile" expression="fieldInvalid('guardian_mobile')" text="clientFieldMessage('guardian_mobile')" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3.5">
                        <button type="button" @click="goBack()" :disabled="saving" class="flex w-full items-center justify-center gap-2 rounded-[9px] border-[1.5px] border-[#d5dde6] px-5.5 py-3.5 text-[15px] font-bold text-[#697585] sm:w-auto sm:flex-none">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>Back
                        </button>
                        <div class="text-center text-[13px] font-semibold text-[#8a95a3] sm:flex-1" x-text="stepHint"></div>
                        <button type="button" @click="goNext()" :disabled="saving || (validationAttempted && !canAdvanceStep)" :class="saving ? 'opacity-60 cursor-wait' : (validationAttempted && !canAdvanceStep ? 'cursor-not-allowed opacity-50' : '')" class="w-full rounded-[9px] px-7.5 py-3.75 text-[15px] font-bold text-white shadow-[0_4px_10px_rgba(13,76,143,.35)] sm:w-auto sm:flex-none" style="background:#0D4C8F">Continue to Documents →</button>
                    </div>
                </div>

                {{-- STEP 3: Documents --}}
                <div x-show="step === 2" x-cloak class="flex flex-col gap-5.5">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-mmsc-blue">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 4v11M12 15l-4-4M12 15l4-4M5 19h14" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </div>
                        <div>
                            <div class="font-serif text-[19px] font-extrabold text-[#0D2530]">Document Upload</div>
                            <div class="text-sm text-[#697585]">Clear scans of your required documents</div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-8">
                        <div class="flex gap-2.5 rounded-[10px] border border-[#0d4a8c] bg-[#f7f9fb] px-4.5 py-4 text-[13px] leading-relaxed text-[#0d4a8c]">
                            <span><strong>Document Upload Guidelines:</strong> Supported formats: JPG, PNG, or PDF. Maximum file size: 5&nbsp;MB per file. Ensure all documents are clear, fully uncropped, flat, and well-lit — blurry or cut-off uploads will delay your verification status.</span>
                        </div>

                        <template x-for="doc in docList" :key="doc.key">
                            <div class="flex flex-col gap-3 rounded-xl border-[1.5px] border-dashed p-5"
                                :data-document-key="doc.key" tabindex="0" :aria-label="'Upload ' + doc.name"
                                :class="validationAttempted && step === 2 && doc.required && !doc.file && !(doc.to_follow && doc.allow_to_follow) ? '!border-red-500 focus:!ring-2 focus:!ring-red-500' : (doc.file ? 'border-[#c6e6d1] bg-[#fbfefc]' : 'border-[#d5dde6] bg-[#fafbfc]')"
                                :style="doc.to_follow ? 'opacity:.6' : 'opacity:1'">
                                {{-- The <label> may wrap the file input and nothing else clickable: a label
                                     forwards its clicks to the FIRST labelable element inside it, so a nested
                                     <button> silently steals every click meant for the file picker. --}}
                                <label @dragover.prevent @drop.prevent="uploadDocument(doc.key, $event.dataTransfer.files)"
                                    class="flex cursor-pointer flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <div class="text-sm font-bold text-[#0D2530]" x-text="doc.name"></div>
                                            <div class="flex-none rounded px-2 py-0.75 text-[10px] font-extrabold tracking-[.06em]"
                                                :class="doc.to_follow ? 'bg-[#fff4e2] text-[#a16207]' : (doc.required ? 'bg-[#fdecec] text-[#c23434]' : 'bg-[#eef1f4] text-[#8a95a3]')"
                                                x-text="doc.to_follow ? 'TO FOLLOW' : (doc.required ? 'REQUIRED' : 'OPTIONAL')"></div>
                                        </div>
                                        <div class="text-[12.5px] text-[#8a95a3]" x-text="doc.to_follow ? 'Marked &quot;To Follow&quot; — submit after enrollment' : doc.note"></div>
                                    </div>
                                    <div x-show="!doc.file && !doc.to_follow" class="flex flex-none items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#eaf3fb] px-4.5 py-2.5 text-[13px] font-bold text-mmsc-blue">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M12 16V5M12 5L8 9M12 5l4 4M5 19h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        Choose file
                                    </div>
                                    <input type="file" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="uploadDocument(doc.key, $event.target.files)">
                                </label>
                                <p x-show="validationAttempted && step === 2 && doc.required && !doc.file && !(doc.to_follow && doc.allow_to_follow)" x-cloak class="text-[13px] leading-5 text-red-600 dark:text-red-400" x-text="doc.name + ' is required.'"></p>
                                <button type="button" x-show="doc.allow_to_follow && !doc.file" x-cloak @click="toggleToFollow(doc)" class="self-start rounded-md border border-[#e0e2e6] bg-white px-3 py-1.5 text-xs font-semibold text-[#556170]" x-text="doc.to_follow ? 'Undo To Follow request' : 'Mark as To Follow'"></button>
                                <div x-show="doc.to_follow && doc.to_follow_reason" x-cloak class="rounded-lg border border-[#f2d9ad] bg-[#fffaf1] px-3.5 py-2.5 text-[12.5px] leading-relaxed text-[#7a5417]">
                                    <div class="font-bold">To Follow — Pending Approval</div>
                                    <div class="mt-0.5">Reason: <span x-text="doc.to_follow_reason"></span></div>
                                    <div class="mt-1 text-[11.5px] text-[#a08050]">The Registrar will review this request and set the official submission deadline.</div>
                                </div>
                                <div x-show="doc.file" x-cloak class="flex items-center gap-2.5 rounded-lg border border-[#c6e6d1] bg-[#eaf7ee] px-3.5 py-2.5">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" class="flex-none"><path d="M5 13l4 4L19 7" stroke="#2f9e58" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                    <div class="flex-1 overflow-hidden text-ellipsis whitespace-nowrap text-[13px] font-semibold text-[#1e6b3c]" x-text="doc.file"></div>
                                    <button type="button" @click="removeUpload(doc.key)" aria-label="Remove file" class="flex h-7 w-7 flex-none items-center justify-center rounded-md bg-[#fdecec] text-[#d64545]">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13M10 11v6M14 11v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- "Mark as To Follow" request. Kept as a modal rather than
                         inline fields so the card stays readable, and so the
                         request reads as something the Registrar must answer. --}}
                    <div x-show="tfModal" x-cloak @click="tfModal = null" class="fixed inset-0 z-[120] flex items-center justify-center bg-[#0d2530]/55 p-4">
                        <div @click.stop class="w-full max-w-[520px] overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_rgba(13,47,82,.28)]">
                            <div class="border-b border-[#eef1f4] px-6 py-5">
                                <div class="font-serif text-[18px] font-extrabold text-[#0D2530]">Request "To Follow"</div>
                                <div class="mt-1 text-[13px] leading-relaxed text-[#697585]">
                                    You are asking the Registrar to let you submit
                                    <strong class="text-[#0D2530]" x-text="tfModal && tfModal.name"></strong> at a later date.
                                    This is a request — the Registrar reviews it against MMSC's fixed submission deadline for the school year.
                                </div>
                            </div>
                            <div class="flex flex-col gap-4 px-6 py-5">
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[11px] font-extrabold uppercase tracking-[.05em] text-[#8a95a3]">Reason <span class="text-[#c23434]">*</span></span>
                                    <select x-model="tfReasonChoice" class="h-11 w-full min-w-0 rounded-[9px] border-[1.5px] border-[#d5dde6] px-3 text-[14px] text-[#0D2530] outline-none">
                                        <option value="">— Select a reason —</option>
                                        <template x-for="r in tfReasons" :key="r">
                                            <option :value="r" x-text="r"></option>
                                        </template>
                                    </select>
                                </label>
                                <label x-show="tfReasonChoice === 'Other'" x-cloak class="flex flex-col gap-1.5">
                                    <span class="text-[11px] font-extrabold uppercase tracking-[.05em] text-[#8a95a3]">Please explain <span class="text-[#c23434]">*</span></span>
                                    <textarea x-model="tfReasonOther" rows="3" placeholder="Tell the Registrar why this document cannot be submitted yet" class="w-full min-w-0 resize-y rounded-[9px] border-[1.5px] border-[#d5dde6] px-3 py-2.5 text-[14px] text-[#0D2530] outline-none"></textarea>
                                </label>
                            </div>
                            <div class="flex flex-col-reverse gap-2.5 border-t border-[#eef1f4] bg-[#f7f9fb] px-6 py-4 sm:flex-row sm:justify-end">
                                <button type="button" @click="tfModal = null" class="rounded-[9px] border-[1.5px] border-[#d5dde6] bg-white px-5 py-2.75 text-[14px] font-bold text-[#697585]">Cancel</button>
                                <button type="button" @click="submitToFollow()" :disabled="!canSubmitToFollow || saving" :class="canSubmitToFollow && !saving ? '' : 'cursor-not-allowed opacity-50'" class="rounded-[9px] px-5 py-2.75 text-[14px] font-bold text-white" style="background:#0D4C8F">Submit request</button>
                            </div>
                        </div>
                    </div>

                    <div x-show="docsAttempted && missingDocs.length" x-cloak class="flex items-start gap-3.5 rounded-xl border border-[#f5c2c2] bg-[#fdecec] px-5 py-4.5">
                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-full bg-[#f8d5d5] text-[#a12b2b]">
                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 3.5h7l4 4v13H7a2 2 0 01-2-2v-13a2 2 0 012-2z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 3.5v4h4" />
                                <path stroke-linecap="round" d="M12 11v3" />
                                <path stroke-linecap="round" d="M12 16.5h.01" />
                            </svg>
                        </div>
                        <div class="text-[13px] leading-relaxed text-[#a12b2b]">
                            <strong>You can't continue to Review yet.</strong>
                            Still required:
                            <span class="font-semibold" x-text="missingDocs.map(d => d.name).join(', ')"></span>.
                        </div>
                    </div>

                    <div x-show="provisional" x-cloak class="flex items-start gap-3 rounded-xl border border-[#f2d9ad] bg-[#fff4e2] px-4 py-3.5">
                        <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#fde9c8] text-[#b7791f]">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 4h.01M10.3 3.9L2.7 17a2 2 0 001.7 3h15.2a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                            </svg>
                        </div>
                        <div class="text-[13px] leading-6 text-[#7a5417]">
                            <strong class="font-bold">Temporary enrollment.</strong>
                            Your SF9 / Report Card is marked <strong>“To Follow.”</strong>
                            Please submit the original document to the Registrar within the required deadline.
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5 rounded-xl border border-[#eef1f4] bg-[#f7f9fb] px-5 py-4.5">
                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-full bg-[#eaf3fb]">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 8v5M12 16.5h.01" stroke="#0D4C8F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /><circle cx="12" cy="12" r="9" stroke="#0D4C8F" stroke-width="1.6" /></svg>
                        </div>
                        <div class="text-[13px] leading-relaxed text-[#556170]">Original documents will still be verified during your scheduled on-site enrollment. Uploading scanned copies only allows the Registrar to perform an initial review before your campus visit.</div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3.5">
                        <button type="button" @click="goBack()" :disabled="saving" class="flex w-full items-center justify-center gap-2 rounded-[9px] border-[1.5px] border-[#d5dde6] px-5.5 py-3.5 text-[15px] font-bold text-[#697585] sm:w-auto sm:flex-none">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>Back
                        </button>
                        <div class="text-center text-[13px] font-semibold text-[#8a95a3] sm:flex-1" x-text="stepHint"></div>
                        <button type="button" @click="goNext()" :disabled="saving || (validationAttempted && !canAdvanceStep)" :class="saving ? 'opacity-60 cursor-wait' : (validationAttempted && !canAdvanceStep ? 'cursor-not-allowed opacity-50' : '')" class="w-full rounded-[9px] px-7.5 py-3.75 text-[15px] font-bold text-white shadow-[0_4px_10px_rgba(13,76,143,.35)] sm:w-auto sm:flex-none" style="background:#0D4C8F">Continue to Review →</button>
                    </div>
                </div>

                {{-- STEP 4: Review & Submit --}}
                <div x-show="step === 3" x-cloak>
                    <div x-show="!submitted" class="flex flex-col gap-5.5">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-mmsc-blue">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M9 12l2 2 4-4" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /><circle cx="12" cy="12" r="9" stroke="#fff" stroke-width="1.8" /></svg>
                            </div>
                            <div>
                                <div class="font-serif text-[19px] font-extrabold text-[#0D2530]">Review &amp; Submit</div>
                                <div class="text-sm text-[#697585]">Confirm your details before final submission</div>
                            </div>
                        </div>

                        <div class="flex flex-col overflow-hidden rounded-2xl bg-white shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                            <div class="border-b border-[#f0f2f4] px-5 py-5 sm:px-8 sm:py-6">
                                <div class="mb-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1 text-[15px] font-bold text-[#0D2530]">Program Selection &amp; Student Type</div>
                                    <button type="button" @click="goToStep(0)" class="flex-none whitespace-nowrap rounded-lg border-[1.5px] border-mmsc-blue bg-white px-4 py-2 text-[13px] font-bold text-mmsc-blue">Edit Section</button>
                                </div>
                                <table class="w-full border-collapse">
                                    <tbody>
                                        <tr><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">Program:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="gradeLabels[f.grade_level] || '—'"></td></tr>
                                        <tr x-show="isSHS"><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">SHS Track &amp; Strand:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="f.shs_track ? (trackLabels[f.shs_track] + (strandLabel ? ' — ' + strandLabel : '')) : '—'"></td></tr>
                                        <tr><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">Applicant Type:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="applicantLabels[f.applicant_type] || '—'"></td></tr>
                                        <tr><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">Voucher Status:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="f.voucher_status === 'no' ? 'Not applicable' : 'Recipient'"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="border-b border-[#f0f2f4] px-5 py-5 sm:px-8 sm:py-6">
                                <div class="mb-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1 text-[15px] font-bold text-[#0D2530]">Personal &amp; Family Information</div>
                                    <button type="button" @click="goToStep(1)" class="flex-none whitespace-nowrap rounded-lg border-[1.5px] border-mmsc-blue bg-white px-4 py-2 text-[13px] font-bold text-mmsc-blue">Edit Section</button>
                                </div>
                                <table class="w-full border-collapse">
                                    <tbody>
                                        <tr><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">Name:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="fullName || '—'"></td></tr>
                                        <tr><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">Date of Birth:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="f.date_of_birth || '—'"></td></tr>
                                        <tr><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">Guardian Email:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="f.guardian_email || '—'"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="px-5 py-5 sm:px-8 sm:py-6">
                                <div class="mb-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1 text-[15px] font-bold text-[#0D2530]">Document Upload</div>
                                    <button type="button" @click="goToStep(2)" class="flex-none whitespace-nowrap rounded-lg border-[1.5px] border-mmsc-blue bg-white px-4 py-2 text-[13px] font-bold text-mmsc-blue">Edit Section</button>
                                </div>
                                <table class="w-full border-collapse">
                                    <tbody>
                                        <tr><td class="w-24 py-1.5 align-top text-[13px] font-semibold text-[#8a95a3] sm:w-45">Documents Uploaded:</td><td class="py-1.5 text-[13.5px] text-[#0D2530]" x-text="uploadedCount + ' of ' + docList.length"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4 rounded-2xl bg-white p-7 shadow-[0_8px_24px_rgba(13,47,82,.07)]">
                            <div class="font-serif text-base font-bold text-mmsc-blue">Data Privacy &amp; Collection Consent</div>
                            <p class="text-[13.5px] leading-relaxed text-[#5b6675]">Under the Philippine Data Privacy Act of 2012 (R.A. 10173): by checking this box, I declare that all information provided in this application is true and accurate. I authorize My Messiah School of Cavite (MMSC) to collect, store, and process the personal and educational records of the applicant in accordance with the Data Privacy Act of 2012 for the purpose of school admission, enrollment, and academic administration.</p>
                            <label class="flex cursor-pointer items-start gap-2.5">
                                <input id="admission-consent" type="checkbox" @change="toggleConsent()" :checked="consent" aria-describedby="consent-error" class="mt-0.75 h-4.25 w-4.25 flex-none">
                                <span class="text-sm font-bold text-[#0D2530]">I agree to the Data Privacy Terms and Conditions</span>
                            </label>
                            <x-form-error name="consent" expression="step === 3 && validationAttempted && !consent" text="'Consent to the Data Privacy Terms and Conditions is required.'" />
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3.5">
                            <button type="button" @click="goBack()" :disabled="saving" class="flex w-full items-center justify-center gap-2 rounded-[9px] border-[1.5px] border-[#d5dde6] px-5.5 py-3.5 text-[15px] font-bold text-[#697585] sm:w-auto sm:flex-none">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>Back
                            </button>
                            <div class="text-center text-[13px] font-semibold text-[#8a95a3] sm:flex-1" x-text="stepHint"></div>
                            <button type="button" @click="submit()" :disabled="saving || (validationAttempted && !canAdvanceStep)" class="w-full rounded-[9px] px-7.5 py-3.75 text-[15px] font-bold text-white sm:w-auto sm:flex-none" :class="!validationAttempted || canAdvanceStep ? 'cursor-pointer shadow-[0_4px_10px_rgba(13,76,143,.35)]' : 'cursor-not-allowed'" :style="!validationAttempted || canAdvanceStep ? 'background:#0D4C8F' : 'background:#d8dde3'">Submit Application</button>
                        </div>
                    </div>

                    {{-- Submitted confirmation. A sibling of the "!submitted" block above —
                         nested inside it, it would be hidden the moment submitted turned true. --}}
                    <div x-show="submitted" x-cloak class="mx-auto flex max-w-[760px] flex-col items-center gap-4 rounded-2xl bg-white p-6 text-center shadow-[0_8px_24px_rgba(13,47,82,.07)] sm:p-11">

                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#e6f5ea]">
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 13l4 4L19 7" stroke="#2f9e58" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <h2 class="font-serif text-2xl font-extrabold text-[#0D2530]">Application Submitted!</h2>

                        <div class="flex flex-col items-center gap-2">
                            <p class="text-sm text-[#697585]">Your Application Reference Code:</p>
                            <div class="flex items-center gap-2.5 rounded-[10px] bg-[#eaf3fb] py-3 pl-6 pr-5">
                                <div class="font-serif text-[22px] font-extrabold tracking-[.03em] text-mmsc-blue" x-text="referenceCode"></div>
                                <button type="button" @click="copyRefCode()" aria-label="Copy reference code" class="flex h-8 w-8 items-center justify-center rounded-md text-mmsc-blue">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="9" y="9" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.8" />
                                        <path d="M5 15V5a2 2 0 012-2h10" stroke="currentColor" stroke-width="1.8" />
                                    </svg>
                                </button>
                            </div>
                            <div x-show="refCodeCopied" x-cloak role="status" aria-live="polite" class="text-xs font-semibold text-[#2f9e58]">Code copied!</div>
                            <p class="text-[12.5px] text-[#8a95a3]">
                                A copy of your submission details and reference code has been sent to
                                <strong class="text-[#697585]" x-text="f.guardian_email"></strong>.
                            </p>
                        </div>

                        <section aria-labelledby="whats-next-heading" class="mt-5 flex w-full flex-col gap-3.5 border-t border-[#eef1f4] pt-5 text-left">
                            <h3 id="whats-next-heading" class="text-[15px] font-bold text-[#0D2530]">What Happens Next</h3>
                            <ol class="flex flex-col gap-3">
                                <li class="flex gap-3">
                                    <span class="flex h-6.5 w-6.5 flex-none items-center justify-center rounded-full bg-mmsc-blue text-xs font-bold text-white" aria-hidden="true">A</span>
                                    <p class="text-[13.5px] leading-relaxed text-[#5b6675]"><strong>Updates:</strong> We’ll email your registered address as your application progresses.</p>
                                </li>
                                <li class="flex gap-3">
                                    <span class="flex h-6.5 w-6.5 flex-none items-center justify-center rounded-full bg-mmsc-orange text-xs font-bold text-white" aria-hidden="true">B</span>
                                    <p class="text-[13.5px] leading-relaxed text-[#5b6675]"><strong>Onsite verification:</strong> If scheduled, bring the original documents requested in your notice to the MMSC Registrar’s Office.</p>
                                </li>
                            </ol>
                        </section>

                        <div class="mt-1 flex w-full flex-col gap-2 border-t border-[#eef1f4] pt-3">
                            <a href="{{ route('admission.e-application.download') }}" class="inline-flex w-full items-center justify-center rounded-[9px] bg-mmsc-blue px-5 py-3 text-[14px] font-bold text-white">Download E-Application</a>
                            <a href="{{ route('admission.track') }}" class="inline-flex w-full items-center justify-center rounded-[9px] border-[1.5px] border-[#0D2530] bg-white px-5 py-3 text-[14px] font-bold text-[#0D2530]">Track Application</a>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div x-show="navigationError" x-cloak @keydown.escape.window="navigationError = ''" class="fixed inset-0 z-[100] flex items-center justify-center bg-[#0d2530]/35 px-5" role="dialog" aria-modal="true" aria-labelledby="navigation-error-title">
            <div @click.outside="navigationError = ''" class="w-full max-w-[420px] rounded-2xl bg-white p-6 shadow-[0_18px_50px_rgba(13,37,48,.22)]">
                <h2 id="navigation-error-title" class="font-serif text-xl font-bold text-[#0D2530]">Application not complete</h2>
                <p class="mt-2 text-[13.5px] leading-relaxed text-[#697585]" x-text="navigationError"></p>
                <button type="button" @click="navigationError = ''" class="mt-5 w-full rounded-[9px] bg-mmsc-blue py-3 text-sm font-bold text-white">Continue Application</button>
            </div>
        </div>

    </div>
</x-layout>