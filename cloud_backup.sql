


SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;


COMMENT ON SCHEMA "public" IS 'standard public schema';



CREATE EXTENSION IF NOT EXISTS "pg_stat_statements" WITH SCHEMA "extensions";






CREATE EXTENSION IF NOT EXISTS "pgcrypto" WITH SCHEMA "extensions";






CREATE EXTENSION IF NOT EXISTS "supabase_vault" WITH SCHEMA "vault";






CREATE EXTENSION IF NOT EXISTS "uuid-ossp" WITH SCHEMA "extensions";





SET default_tablespace = '';

SET default_table_access_method = "heap";


CREATE TABLE IF NOT EXISTS "public"."access_requests" (
    "id" bigint NOT NULL,
    "type" character varying(255) NOT NULL,
    "subject_user_id" bigint,
    "subject_name" character varying(255) NOT NULL,
    "detail" "text" NOT NULL,
    "requested_by" character varying(255) NOT NULL,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "resolved_by_id" bigint,
    "resolved_at" timestamp(0) without time zone,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."access_requests" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."access_requests_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."access_requests_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."access_requests_id_seq" OWNED BY "public"."access_requests"."id";



CREATE TABLE IF NOT EXISTS "public"."accounting_charge_payments" (
    "id" bigint NOT NULL,
    "or_number" character varying(255) NOT NULL,
    "accounting_charge_id" bigint NOT NULL,
    "amount" integer NOT NULL,
    "method" character varying(255) NOT NULL,
    "reference_no" character varying(255),
    "remarks" character varying(255),
    "received_by" bigint,
    "paid_at" timestamp(0) without time zone NOT NULL,
    "voided_at" timestamp(0) without time zone,
    "voided_by" bigint,
    "void_reason" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."accounting_charge_payments" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."accounting_charge_payments_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."accounting_charge_payments_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."accounting_charge_payments_id_seq" OWNED BY "public"."accounting_charge_payments"."id";



CREATE TABLE IF NOT EXISTS "public"."accounting_charges" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "origin" character varying(255) NOT NULL,
    "origin_id" bigint,
    "description" character varying(255) NOT NULL,
    "amount" integer NOT NULL,
    "waived_at" timestamp(0) without time zone,
    "waived_by" bigint,
    "waiver_reason" character varying(255),
    "waiver_authority" character varying(255),
    "voided_at" timestamp(0) without time zone,
    "voided_by" bigint,
    "void_reason" character varying(255),
    "posted_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."accounting_charges" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."accounting_charges_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."accounting_charges_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."accounting_charges_id_seq" OWNED BY "public"."accounting_charges"."id";



CREATE TABLE IF NOT EXISTS "public"."admission_applications" (
    "id" bigint NOT NULL,
    "google_id" character varying(255) NOT NULL,
    "google_email" character varying(255) NOT NULL,
    "google_name" character varying(255),
    "google_avatar" character varying(255),
    "reference_code" character varying(255),
    "status" character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    "current_step" smallint DEFAULT '0'::smallint NOT NULL,
    "academic_year" character varying(255) DEFAULT '2026-2027'::character varying NOT NULL,
    "filler_type" character varying(255),
    "grade_level" character varying(255),
    "shs_track" character varying(255),
    "shs_strand" character varying(255),
    "applicant_type" character varying(255),
    "prev_school_name" character varying(255),
    "prev_school_type" character varying(255),
    "last_grade_completed" character varying(255),
    "school_year_completed" character varying(255),
    "lrn" character varying(255),
    "transfer_reason" character varying(255),
    "voucher_status" character varying(255) DEFAULT 'no'::character varying NOT NULL,
    "voucher_type" character varying(255),
    "first_name" character varying(255),
    "middle_name" character varying(255),
    "no_middle_name" boolean DEFAULT false NOT NULL,
    "last_name" character varying(255),
    "suffix" character varying(255),
    "date_of_birth" "date",
    "gender" character varying(255),
    "place_of_birth" character varying(255),
    "nationality" character varying(255),
    "religion" character varying(255),
    "mother_tongue" character varying(255),
    "address_street" character varying(255),
    "address_barangay" character varying(255),
    "address_city" character varying(255),
    "address_province" character varying(255),
    "address_zip" character varying(255),
    "telephone_no" character varying(255),
    "has_sibling" boolean DEFAULT false NOT NULL,
    "siblings" json,
    "father_name" character varying(255),
    "father_occupation" character varying(255),
    "father_mobile" character varying(255),
    "mother_name" character varying(255),
    "mother_occupation" character varying(255),
    "mother_mobile" character varying(255),
    "guardian_name" character varying(255),
    "guardian_relation" character varying(255),
    "guardian_email" character varying(255),
    "guardian_mobile" character varying(255),
    "consent_at" timestamp(0) without time zone,
    "submitted_at" timestamp(0) without time zone,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "review_status" character varying(255),
    "resubmission" boolean DEFAULT false NOT NULL,
    "onsite_scheduled_at" timestamp(0) without time zone,
    "onsite_verified_at" timestamp(0) without time zone,
    "enrolled_at" timestamp(0) without time zone,
    "rejected_at" timestamp(0) without time zone,
    "rejection_reason" "text",
    "registrar_remarks" "text",
    "expires_at" timestamp(0) without time zone,
    "last_reminder_day" smallint,
    "reviewed_by" bigint,
    "reviewed_at" timestamp(0) without time zone,
    "student_user_id" bigint,
    "parent_user_id" bigint,
    "student_portal_opt_in" boolean,
    "is_walk_in" boolean DEFAULT false NOT NULL,
    "walked_in_by" bigint,
    "walked_in_at" timestamp(0) without time zone,
    "ip_ethnic_group" character varying(255)
);


ALTER TABLE "public"."admission_applications" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."admission_applications_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."admission_applications_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."admission_applications_id_seq" OWNED BY "public"."admission_applications"."id";



CREATE TABLE IF NOT EXISTS "public"."admission_assessments" (
    "id" bigint NOT NULL,
    "admission_application_id" bigint NOT NULL,
    "grade_label" character varying(255) NOT NULL,
    "tuition" integer NOT NULL,
    "other_fees" integer NOT NULL,
    "subsidy_type" character varying(255),
    "subsidy_amount" integer DEFAULT 0 NOT NULL,
    "shs_voucher_category" character varying(255),
    "net_tuition" integer NOT NULL,
    "net_total" integer NOT NULL,
    "payment_plan" character varying(255) NOT NULL,
    "downpayment_required" integer NOT NULL,
    "installment_count" integer DEFAULT 0 NOT NULL,
    "installment_amount" integer DEFAULT 0 NOT NULL,
    "remarks" "text",
    "assessed_by" bigint,
    "assessed_at" timestamp(0) without time zone,
    "cleared_at" timestamp(0) without time zone,
    "cleared_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."admission_assessments" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."admission_assessments_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."admission_assessments_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."admission_assessments_id_seq" OWNED BY "public"."admission_assessments"."id";



CREATE TABLE IF NOT EXISTS "public"."admission_documents" (
    "id" bigint NOT NULL,
    "admission_application_id" bigint,
    "doc_key" character varying(255) NOT NULL,
    "original_name" character varying(255),
    "path" character varying(255),
    "mime_type" character varying(255),
    "size" bigint,
    "to_follow" boolean DEFAULT false NOT NULL,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "remarks" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "to_follow_reason" "text",
    "to_follow_expected_at" "date",
    "to_follow_deadline" "date",
    "to_follow_decline_reason" "text",
    "requires_affidavit" boolean DEFAULT false NOT NULL,
    "affidavit_status" character varying(255),
    "affidavit_path" character varying(255),
    "affidavit_original_name" character varying(255),
    "affidavit_remarks" "text",
    "flag_reason" character varying(255),
    "verified_at" timestamp(0) without time zone,
    "verified_by" bigint,
    "to_follow_deadline_set_by" bigint,
    "to_follow_deadline_set_at" timestamp(0) without time zone,
    "received_at" timestamp(0) without time zone,
    "received_by" bigint,
    "received_without_copy" boolean DEFAULT false NOT NULL,
    "last_reminder_day" integer,
    "last_reminder_sent_at" timestamp(0) without time zone,
    "adviser_presented_at" timestamp(0) without time zone,
    "adviser_presented_by" bigint,
    "adviser_presented_kind" character varying(255),
    "adviser_presented_note" character varying(255),
    "student_id" bigint,
    "source" character varying(255) DEFAULT 'admission'::character varying NOT NULL
);


ALTER TABLE "public"."admission_documents" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."admission_documents_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."admission_documents_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."admission_documents_id_seq" OWNED BY "public"."admission_documents"."id";



CREATE TABLE IF NOT EXISTS "public"."admission_payments" (
    "id" bigint NOT NULL,
    "admission_application_id" bigint NOT NULL,
    "admission_assessment_id" bigint,
    "or_number" character varying(255) NOT NULL,
    "amount" integer NOT NULL,
    "method" character varying(255) NOT NULL,
    "reference" character varying(255),
    "particular" character varying(255) DEFAULT 'Admission down payment'::character varying NOT NULL,
    "paid_at" timestamp(0) without time zone NOT NULL,
    "recorded_by" bigint,
    "remarks" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."admission_payments" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."admission_payments_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."admission_payments_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."admission_payments_id_seq" OWNED BY "public"."admission_payments"."id";



CREATE TABLE IF NOT EXISTS "public"."announcements" (
    "id" bigint NOT NULL,
    "headline" character varying(255) NOT NULL,
    "message" "text" NOT NULL,
    "category" character varying(255) NOT NULL,
    "visibility" json NOT NULL,
    "publish_on" "date",
    "show_until" "date",
    "pinned" boolean DEFAULT false NOT NULL,
    "attachments" json,
    "school_calendar_date_id" bigint,
    "academic_year" character varying(255),
    "created_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."announcements" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."announcements_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."announcements_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."announcements_id_seq" OWNED BY "public"."announcements"."id";



CREATE TABLE IF NOT EXISTS "public"."audit_logs" (
    "id" bigint NOT NULL,
    "actor_id" bigint,
    "actor_name" character varying(255) NOT NULL,
    "actor_role" character varying(255),
    "action" character varying(255) NOT NULL,
    "subject" character varying(255) NOT NULL,
    "kind" character varying(255) NOT NULL,
    "severity" character varying(255) DEFAULT 'info'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone
);


ALTER TABLE "public"."audit_logs" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."audit_logs_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."audit_logs_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."audit_logs_id_seq" OWNED BY "public"."audit_logs"."id";



CREATE TABLE IF NOT EXISTS "public"."cache" (
    "key" character varying(255) NOT NULL,
    "value" "text" NOT NULL,
    "expiration" integer NOT NULL
);


ALTER TABLE "public"."cache" OWNER TO "postgres";


CREATE TABLE IF NOT EXISTS "public"."cache_locks" (
    "key" character varying(255) NOT NULL,
    "owner" character varying(255) NOT NULL,
    "expiration" integer NOT NULL
);


ALTER TABLE "public"."cache_locks" OWNER TO "postgres";


CREATE TABLE IF NOT EXISTS "public"."canteen_accounts" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "type" character varying(255) DEFAULT 'charge'::character varying NOT NULL,
    "status" character varying(255) DEFAULT 'active'::character varying NOT NULL,
    "credit_limit" integer,
    "notes" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."canteen_accounts" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."canteen_accounts_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."canteen_accounts_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."canteen_accounts_id_seq" OWNED BY "public"."canteen_accounts"."id";



CREATE TABLE IF NOT EXISTS "public"."canteen_adjustment_requests" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "canteen_account_id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "canteen_transaction_id" bigint,
    "academic_year" character varying(255) NOT NULL,
    "kind" character varying(255) NOT NULL,
    "amount" integer NOT NULL,
    "reason" "text" NOT NULL,
    "requested_by" bigint,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "decided_by" bigint,
    "decided_at" timestamp(0) without time zone,
    "decision_note" "text",
    "authority" character varying(255),
    "authority_reference" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."canteen_adjustment_requests" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."canteen_adjustment_requests_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."canteen_adjustment_requests_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."canteen_adjustment_requests_id_seq" OWNED BY "public"."canteen_adjustment_requests"."id";



CREATE TABLE IF NOT EXISTS "public"."canteen_transactions" (
    "id" bigint NOT NULL,
    "ticket_no" character varying(255) NOT NULL,
    "canteen_account_id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "kind" character varying(255) NOT NULL,
    "particular" character varying(255) NOT NULL,
    "amount" integer NOT NULL,
    "payment_mode" character varying(255),
    "posted_by" bigint,
    "transacted_at" timestamp(0) without time zone NOT NULL,
    "accounting_charge_id" bigint,
    "accounting_reference" character varying(255),
    "voided_at" timestamp(0) without time zone,
    "voided_by" bigint,
    "void_reason" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."canteen_transactions" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."canteen_transactions_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."canteen_transactions_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."canteen_transactions_id_seq" OWNED BY "public"."canteen_transactions"."id";



CREATE TABLE IF NOT EXISTS "public"."capabilities" (
    "id" bigint NOT NULL,
    "key" character varying(255) NOT NULL,
    "label" character varying(255) NOT NULL,
    "description" character varying(255),
    "sort_order" smallint DEFAULT '0'::smallint NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."capabilities" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."capabilities_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."capabilities_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."capabilities_id_seq" OWNED BY "public"."capabilities"."id";



CREATE TABLE IF NOT EXISTS "public"."cashier_drawer_sessions" (
    "id" bigint NOT NULL,
    "user_id" bigint NOT NULL,
    "business_date" "date" NOT NULL,
    "opening_float" integer DEFAULT 0 NOT NULL,
    "opened_at" timestamp(0) without time zone NOT NULL,
    "status" character varying(255) DEFAULT 'open'::character varying NOT NULL,
    "counted_cash" integer,
    "closed_at" timestamp(0) without time zone,
    "closing_notes" "text",
    "submitted_at" timestamp(0) without time zone,
    "reviewed_by" bigint,
    "reviewed_at" timestamp(0) without time zone,
    "review_notes" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."cashier_drawer_sessions" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."cashier_drawer_sessions_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."cashier_drawer_sessions_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."cashier_drawer_sessions_id_seq" OWNED BY "public"."cashier_drawer_sessions"."id";



CREATE TABLE IF NOT EXISTS "public"."clearance_escalations" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "department" character varying(255) NOT NULL,
    "kind" character varying(255) NOT NULL,
    "title" character varying(255) NOT NULL,
    "amount" integer,
    "reason" "text" NOT NULL,
    "origin" character varying(255),
    "origin_id" bigint,
    "attachment_path" character varying(255),
    "attachment_original_name" character varying(255),
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "requested_by" bigint,
    "requested_at" timestamp(0) without time zone,
    "decision_reason" "text",
    "decided_by" bigint,
    "decided_at" timestamp(0) without time zone,
    "decision_snapshot" json,
    "acted_at" timestamp(0) without time zone,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."clearance_escalations" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."clearance_escalations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."clearance_escalations_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."clearance_escalations_id_seq" OWNED BY "public"."clearance_escalations"."id";



CREATE TABLE IF NOT EXISTS "public"."data_correction_requests" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "requested_by" bigint,
    "requester_role" character varying(255) NOT NULL,
    "requester_name" character varying(255) NOT NULL,
    "field_key" character varying(255) NOT NULL,
    "current_value" "text",
    "requested_value" "text" NOT NULL,
    "reason" "text" NOT NULL,
    "document_path" character varying(255) NOT NULL,
    "document_name" character varying(255) NOT NULL,
    "document_mime" character varying(255),
    "document_size" integer,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "decided_by" bigint,
    "decided_at" timestamp(0) without time zone,
    "decision_note" "text",
    "applied_value" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."data_correction_requests" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."data_correction_requests_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."data_correction_requests_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."data_correction_requests_id_seq" OWNED BY "public"."data_correction_requests"."id";



CREATE TABLE IF NOT EXISTS "public"."document_reminders" (
    "id" bigint NOT NULL,
    "student_id" bigint,
    "admission_application_id" bigint,
    "admission_document_id" bigint,
    "student_name" character varying(255) NOT NULL,
    "doc_key" character varying(255) NOT NULL,
    "document_name" character varying(255) NOT NULL,
    "deadline_at" "date",
    "document_status" character varying(255),
    "recipient_name" character varying(255),
    "recipient_email" character varying(255),
    "reminder_type" character varying(255) DEFAULT 'manual'::character varying NOT NULL,
    "delivery_status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "general_note" "text",
    "failure_reason" "text",
    "sent_at" timestamp(0) without time zone,
    "sent_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."document_reminders" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."document_reminders_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."document_reminders_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."document_reminders_id_seq" OWNED BY "public"."document_reminders"."id";



CREATE TABLE IF NOT EXISTS "public"."document_request_events" (
    "id" bigint NOT NULL,
    "document_request_id" bigint NOT NULL,
    "actor_id" bigint,
    "actor_name" character varying(255),
    "event" character varying(255) NOT NULL,
    "description" "text" NOT NULL,
    "visible_to_family" boolean DEFAULT true NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."document_request_events" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."document_request_events_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."document_request_events_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."document_request_events_id_seq" OWNED BY "public"."document_request_events"."id";



CREATE TABLE IF NOT EXISTS "public"."document_requests" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "student_id" bigint NOT NULL,
    "requested_by" bigint,
    "requester_role" character varying(255) NOT NULL,
    "requester_name" character varying(255) NOT NULL,
    "document_key" character varying(255) NOT NULL,
    "document_label" character varying(255) NOT NULL,
    "purpose" character varying(255) NOT NULL,
    "copies" smallint DEFAULT '1'::smallint NOT NULL,
    "note" "text",
    "status" character varying(255) DEFAULT 'submitted'::character varying NOT NULL,
    "clearance_snapshot" json,
    "school_to_school" boolean DEFAULT false NOT NULL,
    "receiving_school" character varying(255),
    "receiving_contact" character varying(255),
    "receiving_email" character varying(255),
    "transfer_reason" character varying(255),
    "preferred_method" character varying(255),
    "record_request_id" bigint,
    "overridden_by" bigint,
    "overridden_at" timestamp(0) without time zone,
    "override_reason" "text",
    "override_holds" json,
    "released_by" bigint,
    "released_at" timestamp(0) without time zone,
    "released_to" character varying(255),
    "claimed_at" timestamp(0) without time zone,
    "cancelled_at" timestamp(0) without time zone,
    "cancel_reason" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."document_requests" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."document_requests_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."document_requests_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."document_requests_id_seq" OWNED BY "public"."document_requests"."id";



CREATE TABLE IF NOT EXISTS "public"."document_requirements" (
    "id" bigint NOT NULL,
    "doc_key" character varying(255) NOT NULL,
    "grade_level" character varying(255),
    "applicant_type" character varying(255),
    "is_required" boolean DEFAULT true NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."document_requirements" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."document_requirements_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."document_requirements_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."document_requirements_id_seq" OWNED BY "public"."document_requirements"."id";



CREATE TABLE IF NOT EXISTS "public"."enrollment_candidates" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "from_academic_year" character varying(255) NOT NULL,
    "to_academic_year" character varying(255) NOT NULL,
    "from_grade_level" character varying(255) NOT NULL,
    "to_grade_level" character varying(255),
    "outcome" character varying(255) NOT NULL,
    "needs_strand_choice" boolean DEFAULT false NOT NULL,
    "track" character varying(255),
    "strand" character varying(255),
    "status" character varying(255) DEFAULT 'candidate'::character varying NOT NULL,
    "intent_confirmed_at" timestamp(0) without time zone,
    "intent_confirmed_by" bigint,
    "decline_reason" character varying(255),
    "section_id" bigint,
    "finalized_at" timestamp(0) without time zone,
    "finalized_by" bigint,
    "cancel_reason" character varying(255),
    "notes" "text",
    "created_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."enrollment_candidates" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."enrollment_candidates_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."enrollment_candidates_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."enrollment_candidates_id_seq" OWNED BY "public"."enrollment_candidates"."id";



CREATE TABLE IF NOT EXISTS "public"."enrollment_periods" (
    "id" bigint NOT NULL,
    "school_year_id" bigint NOT NULL,
    "period_key" character varying(255) NOT NULL,
    "opens_on" "date",
    "closes_on" "date",
    "note" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."enrollment_periods" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."enrollment_periods_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."enrollment_periods_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."enrollment_periods_id_seq" OWNED BY "public"."enrollment_periods"."id";



CREATE TABLE IF NOT EXISTS "public"."failed_jobs" (
    "id" bigint NOT NULL,
    "uuid" character varying(255) NOT NULL,
    "connection" "text" NOT NULL,
    "queue" "text" NOT NULL,
    "payload" "text" NOT NULL,
    "exception" "text" NOT NULL,
    "failed_at" timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE "public"."failed_jobs" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."failed_jobs_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."failed_jobs_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."failed_jobs_id_seq" OWNED BY "public"."failed_jobs"."id";



CREATE TABLE IF NOT EXISTS "public"."fee_settings" (
    "id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "category" character varying(255) NOT NULL,
    "scope_key" character varying(255) NOT NULL,
    "amount" numeric(12,2) NOT NULL,
    "updated_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."fee_settings" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."fee_settings_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."fee_settings_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."fee_settings_id_seq" OWNED BY "public"."fee_settings"."id";



CREATE TABLE IF NOT EXISTS "public"."grade_level_settings" (
    "id" bigint NOT NULL,
    "grade_level" character varying(255) NOT NULL,
    "band" character varying(255) NOT NULL,
    "is_offered" boolean DEFAULT true NOT NULL,
    "max_section_size" smallint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."grade_level_settings" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."grade_level_settings_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."grade_level_settings_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."grade_level_settings_id_seq" OWNED BY "public"."grade_level_settings"."id";



CREATE TABLE IF NOT EXISTS "public"."guidance_cases" (
    "id" bigint NOT NULL,
    "case_no" character varying(255) NOT NULL,
    "student_id" bigint NOT NULL,
    "category" character varying(255) NOT NULL,
    "incident" character varying(255) NOT NULL,
    "referred_by" character varying(255),
    "counselor_id" bigint,
    "status" character varying(255) DEFAULT 'open'::character varying NOT NULL,
    "clearance_impact" character varying(255) DEFAULT 'none'::character varying NOT NULL,
    "hold_reason" character varying(255),
    "opened_at" timestamp(0) without time zone,
    "resolved_at" timestamp(0) without time zone,
    "resolved_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."guidance_cases" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."guidance_cases_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."guidance_cases_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."guidance_cases_id_seq" OWNED BY "public"."guidance_cases"."id";



CREATE TABLE IF NOT EXISTS "public"."guidance_requirements" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "guidance_case_id" bigint,
    "kind" character varying(255) NOT NULL,
    "title" character varying(255) NOT NULL,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "assigned_hours" integer,
    "rendered_hours" integer,
    "due_at" "date",
    "completed_at" timestamp(0) without time zone,
    "completed_by" bigint,
    "remarks" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."guidance_requirements" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."guidance_requirements_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."guidance_requirements_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."guidance_requirements_id_seq" OWNED BY "public"."guidance_requirements"."id";



CREATE TABLE IF NOT EXISTS "public"."guidance_sessions" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "guidance_case_id" bigint,
    "session_type" character varying(255) NOT NULL,
    "session_date" "date" NOT NULL,
    "counselor_id" bigint,
    "service_classification" character varying(255),
    "follow_up_required" boolean DEFAULT false NOT NULL,
    "next_action_at" "date",
    "confidential_notes" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."guidance_sessions" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."guidance_sessions_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."guidance_sessions_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."guidance_sessions_id_seq" OWNED BY "public"."guidance_sessions"."id";



CREATE TABLE IF NOT EXISTS "public"."job_batches" (
    "id" character varying(255) NOT NULL,
    "name" character varying(255) NOT NULL,
    "total_jobs" integer NOT NULL,
    "pending_jobs" integer NOT NULL,
    "failed_jobs" integer NOT NULL,
    "failed_job_ids" "text" NOT NULL,
    "options" "text",
    "cancelled_at" integer,
    "created_at" integer NOT NULL,
    "finished_at" integer
);


ALTER TABLE "public"."job_batches" OWNER TO "postgres";


CREATE TABLE IF NOT EXISTS "public"."jobs" (
    "id" bigint NOT NULL,
    "queue" character varying(255) NOT NULL,
    "payload" "text" NOT NULL,
    "attempts" smallint NOT NULL,
    "reserved_at" integer,
    "available_at" integer NOT NULL,
    "created_at" integer NOT NULL
);


ALTER TABLE "public"."jobs" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."jobs_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."jobs_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."jobs_id_seq" OWNED BY "public"."jobs"."id";



CREATE TABLE IF NOT EXISTS "public"."learner_imports" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "user_id" bigint,
    "mode" character varying(255) NOT NULL,
    "template" character varying(255) NOT NULL,
    "file_name" character varying(255) NOT NULL,
    "file_path" character varying(255) NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "grade_level" character varying(255),
    "section" character varying(255),
    "term" character varying(255),
    "track" character varying(255),
    "strand" character varying(255),
    "duplicate_policy" character varying(255) DEFAULT 'skip'::character varying NOT NULL,
    "enrollment_status" character varying(255),
    "rows_uploaded" integer DEFAULT 0 NOT NULL,
    "rows_ready" integer DEFAULT 0 NOT NULL,
    "rows_duplicate" integer DEFAULT 0 NOT NULL,
    "rows_invalid" integer DEFAULT 0 NOT NULL,
    "rows_imported" integer DEFAULT 0 NOT NULL,
    "rows_updated" integer DEFAULT 0 NOT NULL,
    "rows_skipped" integer DEFAULT 0 NOT NULL,
    "status" character varying(255) DEFAULT 'validated'::character varying NOT NULL,
    "committed_at" timestamp(0) without time zone,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."learner_imports" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."learner_imports_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."learner_imports_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."learner_imports_id_seq" OWNED BY "public"."learner_imports"."id";



CREATE TABLE IF NOT EXISTS "public"."library_accountabilities" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "student_id" bigint NOT NULL,
    "library_loan_id" bigint,
    "academic_year" character varying(255) NOT NULL,
    "kind" character varying(255) NOT NULL,
    "description" character varying(255) NOT NULL,
    "status" character varying(255) DEFAULT 'outstanding'::character varying NOT NULL,
    "details" "text",
    "raised_by" bigint,
    "resolved_at" timestamp(0) without time zone,
    "resolved_by" bigint,
    "resolution_reason" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."library_accountabilities" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."library_accountabilities_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."library_accountabilities_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."library_accountabilities_id_seq" OWNED BY "public"."library_accountabilities"."id";



CREATE TABLE IF NOT EXISTS "public"."library_loans" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "library_material_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "borrowed_at" "date" NOT NULL,
    "due_at" "date" NOT NULL,
    "returned_at" timestamp(0) without time zone,
    "status" character varying(255) DEFAULT 'borrowed'::character varying NOT NULL,
    "issued_by" bigint,
    "received_by" bigint,
    "remarks" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."library_loans" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."library_loans_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."library_loans_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."library_loans_id_seq" OWNED BY "public"."library_loans"."id";



CREATE TABLE IF NOT EXISTS "public"."library_materials" (
    "id" bigint NOT NULL,
    "accession_no" character varying(255) NOT NULL,
    "title" character varying(255) NOT NULL,
    "author" character varying(255),
    "category" character varying(255),
    "replacement_value" integer,
    "status" character varying(255) DEFAULT 'available'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."library_materials" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."library_materials_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."library_materials_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."library_materials_id_seq" OWNED BY "public"."library_materials"."id";



CREATE TABLE IF NOT EXISTS "public"."migrations" (
    "id" integer NOT NULL,
    "migration" character varying(255) NOT NULL,
    "batch" integer NOT NULL
);


ALTER TABLE "public"."migrations" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."migrations_id_seq"
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."migrations_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."migrations_id_seq" OWNED BY "public"."migrations"."id";



CREATE TABLE IF NOT EXISTS "public"."notification_settings" (
    "id" bigint NOT NULL,
    "setting_key" character varying(255) NOT NULL,
    "enabled" boolean DEFAULT true NOT NULL,
    "updated_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."notification_settings" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."notification_settings_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."notification_settings_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."notification_settings_id_seq" OWNED BY "public"."notification_settings"."id";



CREATE TABLE IF NOT EXISTS "public"."password_reset_tokens" (
    "email" character varying(255) NOT NULL,
    "token" character varying(255) NOT NULL,
    "created_at" timestamp(0) without time zone
);


ALTER TABLE "public"."password_reset_tokens" OWNER TO "postgres";


CREATE TABLE IF NOT EXISTS "public"."role_permissions" (
    "id" bigint NOT NULL,
    "role" character varying(255) NOT NULL,
    "capability_key" character varying(255) NOT NULL,
    "level" character varying(255) DEFAULT 'none'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."role_permissions" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."role_permissions_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."role_permissions_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."role_permissions_id_seq" OWNED BY "public"."role_permissions"."id";



CREATE TABLE IF NOT EXISTS "public"."rollover_runs" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "from_academic_year" character varying(255) NOT NULL,
    "to_academic_year" character varying(255) NOT NULL,
    "created_count" integer DEFAULT 0 NOT NULL,
    "skipped_count" integer DEFAULT 0 NOT NULL,
    "candidate_ids" json,
    "run_by" bigint,
    "reversed_at" timestamp(0) without time zone,
    "reversed_by" bigint,
    "reverse_reason" "text",
    "reversed_count" integer DEFAULT 0 NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."rollover_runs" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."rollover_runs_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."rollover_runs_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."rollover_runs_id_seq" OWNED BY "public"."rollover_runs"."id";



CREATE TABLE IF NOT EXISTS "public"."school_calendar_dates" (
    "id" bigint NOT NULL,
    "date" "date" NOT NULL,
    "type" character varying(255) NOT NULL,
    "label" character varying(255) NOT NULL,
    "created_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "ends_on" "date",
    "grade_band" character varying(255),
    "is_public" boolean DEFAULT false NOT NULL,
    "note" "text",
    "academic_year" character varying(255)
);


ALTER TABLE "public"."school_calendar_dates" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."school_calendar_dates_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."school_calendar_dates_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."school_calendar_dates_id_seq" OWNED BY "public"."school_calendar_dates"."id";



CREATE TABLE IF NOT EXISTS "public"."school_head_assignments" (
    "id" bigint NOT NULL,
    "user_id" bigint NOT NULL,
    "scope" character varying(255) NOT NULL,
    "assigned_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."school_head_assignments" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."school_head_assignments_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."school_head_assignments_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."school_head_assignments_id_seq" OWNED BY "public"."school_head_assignments"."id";



CREATE TABLE IF NOT EXISTS "public"."school_profiles" (
    "id" bigint NOT NULL,
    "name" character varying(255),
    "deped_school_id" character varying(255),
    "region" character varying(255),
    "division" character varying(255),
    "district" character varying(255),
    "curriculum" character varying(255),
    "address" "text",
    "contact_number" character varying(255),
    "email" character varying(255),
    "registrar_name" character varying(255),
    "principal_name" character varying(255),
    "updated_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."school_profiles" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."school_profiles_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."school_profiles_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."school_profiles_id_seq" OWNED BY "public"."school_profiles"."id";



CREATE TABLE IF NOT EXISTS "public"."school_record_events" (
    "id" bigint NOT NULL,
    "school_record_request_id" bigint NOT NULL,
    "actor_id" bigint,
    "actor_name" character varying(255),
    "event" character varying(255) NOT NULL,
    "description" "text" NOT NULL,
    "channel" character varying(255),
    "outcome" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."school_record_events" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."school_record_events_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."school_record_events_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."school_record_events_id_seq" OWNED BY "public"."school_record_events"."id";



CREATE TABLE IF NOT EXISTS "public"."school_record_requests" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "direction" character varying(255) NOT NULL,
    "student_id" bigint,
    "learner_name" character varying(255) NOT NULL,
    "learner_level" character varying(255),
    "school_name" character varying(255) NOT NULL,
    "school_address" character varying(255),
    "contact_person" character varying(255),
    "contact_email" character varying(255),
    "contact_phone" character varying(255),
    "documents" json NOT NULL,
    "reason" character varying(255),
    "method" character varying(255),
    "notes" "text",
    "status" character varying(255) NOT NULL,
    "sent_at" timestamp(0) without time zone,
    "next_followup_at" timestamp(0) without time zone,
    "followup_count" smallint DEFAULT '0'::smallint NOT NULL,
    "last_followup_at" timestamp(0) without time zone,
    "received_at" timestamp(0) without time zone,
    "record_received_at" timestamp(0) without time zone,
    "verified_at" timestamp(0) without time zone,
    "transmitted_at" timestamp(0) without time zone,
    "acknowledged_at" timestamp(0) without time zone,
    "closed_at" timestamp(0) without time zone,
    "attachment_path" character varying(255),
    "attachment_name" character varying(255),
    "released_to" character varying(255),
    "release_method" character varying(255),
    "release_note" "text",
    "created_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."school_record_requests" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."school_record_requests_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."school_record_requests_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."school_record_requests_id_seq" OWNED BY "public"."school_record_requests"."id";



CREATE TABLE IF NOT EXISTS "public"."school_years" (
    "id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "status" character varying(255) DEFAULT 'planning'::character varying NOT NULL,
    "starts_on" "date",
    "ends_on" "date",
    "term_1_ends_on" "date",
    "term_2_ends_on" "date",
    "eosy_starts_on" "date",
    "eosy_ends_on" "date",
    "updated_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."school_years" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."school_years_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."school_years_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."school_years_id_seq" OWNED BY "public"."school_years"."id";



CREATE TABLE IF NOT EXISTS "public"."section_transfer_requests" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "requested_by" bigint,
    "requester_role" character varying(255) NOT NULL,
    "requester_name" character varying(255) NOT NULL,
    "from_section_id" bigint,
    "to_section_id" bigint NOT NULL,
    "from_section_label" character varying(255),
    "to_section_label" character varying(255) NOT NULL,
    "reason" "text" NOT NULL,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "decided_by" bigint,
    "decided_at" timestamp(0) without time zone,
    "decision_note" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."section_transfer_requests" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."section_transfer_requests_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."section_transfer_requests_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."section_transfer_requests_id_seq" OWNED BY "public"."section_transfer_requests"."id";



CREATE TABLE IF NOT EXISTS "public"."sections" (
    "id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "grade_level" character varying(255) NOT NULL,
    "strand" character varying(255),
    "name" character varying(255) NOT NULL,
    "adviser_id" bigint,
    "capacity" integer DEFAULT 40 NOT NULL,
    "is_finalized" boolean DEFAULT false NOT NULL,
    "finalized_at" timestamp(0) without time zone,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "finalized_by" bigint,
    "min_students" integer
);


ALTER TABLE "public"."sections" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."sections_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."sections_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."sections_id_seq" OWNED BY "public"."sections"."id";



CREATE TABLE IF NOT EXISTS "public"."security_incident_events" (
    "id" bigint NOT NULL,
    "security_incident_id" bigint NOT NULL,
    "kind" character varying(255) NOT NULL,
    "summary" "text" NOT NULL,
    "actor_id" bigint,
    "actor_name" character varying(255),
    "created_at" timestamp(0) without time zone
);


ALTER TABLE "public"."security_incident_events" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."security_incident_events_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."security_incident_events_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."security_incident_events_id_seq" OWNED BY "public"."security_incident_events"."id";



CREATE TABLE IF NOT EXISTS "public"."security_incidents" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "type" character varying(255) NOT NULL,
    "severity" character varying(255) DEFAULT 'info'::character varying NOT NULL,
    "status" character varying(255) DEFAULT 'open'::character varying NOT NULL,
    "discovered_at" timestamp(0) without time zone NOT NULL,
    "reported_by" bigint,
    "reporter_name" character varying(255),
    "description" "text" NOT NULL,
    "affected_scope" "text",
    "containment_action" "text",
    "resolution" "text",
    "notifiable" boolean,
    "notifiability_reason" "text",
    "notifiability_decided_at" timestamp(0) without time zone,
    "notifiability_decided_by" bigint,
    "notification_status" character varying(255),
    "notification_note" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."security_incidents" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."security_incidents_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."security_incidents_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."security_incidents_id_seq" OWNED BY "public"."security_incidents"."id";



CREATE TABLE IF NOT EXISTS "public"."security_policies" (
    "id" bigint NOT NULL,
    "require_2fa_for_privileged" boolean DEFAULT true NOT NULL,
    "failed_login_threshold" smallint,
    "session_timeout_minutes" smallint,
    "password_min_length" smallint,
    "password_requires_upper" boolean DEFAULT true NOT NULL,
    "password_requires_number" boolean DEFAULT true NOT NULL,
    "updated_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."security_policies" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."security_policies_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."security_policies_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."security_policies_id_seq" OWNED BY "public"."security_policies"."id";



CREATE TABLE IF NOT EXISTS "public"."sessions" (
    "id" character varying(255) NOT NULL,
    "user_id" bigint,
    "ip_address" character varying(45),
    "user_agent" "text",
    "payload" "text" NOT NULL,
    "last_activity" integer NOT NULL
);


ALTER TABLE "public"."sessions" OWNER TO "postgres";


CREATE TABLE IF NOT EXISTS "public"."student_academic_records" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "school_year" character varying(255) NOT NULL,
    "grade_level" character varying(255) NOT NULL,
    "section_name" character varying(255),
    "school" character varying(255) NOT NULL,
    "average" numeric(5,2),
    "eosy_result" character varying(255),
    "source" character varying(255) DEFAULT 'admission'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."student_academic_records" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_academic_records_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_academic_records_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_academic_records_id_seq" OWNED BY "public"."student_academic_records"."id";



CREATE TABLE IF NOT EXISTS "public"."student_assessment_items" (
    "id" bigint NOT NULL,
    "student_assessment_id" bigint NOT NULL,
    "category" character varying(255) NOT NULL,
    "label" character varying(255) NOT NULL,
    "note" "text",
    "amount" integer NOT NULL,
    "sort_order" smallint DEFAULT '0'::smallint NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."student_assessment_items" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_assessment_items_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_assessment_items_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_assessment_items_id_seq" OWNED BY "public"."student_assessment_items"."id";



CREATE TABLE IF NOT EXISTS "public"."student_assessments" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "grade_level" character varying(255) NOT NULL,
    "strand" character varying(255),
    "payment_plan" character varying(255) NOT NULL,
    "subsidy_type" character varying(255),
    "subsidy_amount" integer DEFAULT 0 NOT NULL,
    "subsidy_reference" character varying(255),
    "status" character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    "assessed_by" bigint,
    "finalized_at" timestamp(0) without time zone,
    "voided_at" timestamp(0) without time zone,
    "voided_by" bigint,
    "void_reason" character varying(255),
    "notes" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."student_assessments" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_assessments_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_assessments_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_assessments_id_seq" OWNED BY "public"."student_assessments"."id";



CREATE TABLE IF NOT EXISTS "public"."student_clearances" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "department" character varying(255) NOT NULL,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "reason" character varying(255),
    "updated_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "checklist" json
);


ALTER TABLE "public"."student_clearances" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_clearances_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_clearances_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_clearances_id_seq" OWNED BY "public"."student_clearances"."id";



CREATE TABLE IF NOT EXISTS "public"."student_payment_allocations" (
    "id" bigint NOT NULL,
    "student_payment_id" bigint NOT NULL,
    "student_assessment_item_id" bigint NOT NULL,
    "amount" integer NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."student_payment_allocations" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_payment_allocations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_payment_allocations_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_payment_allocations_id_seq" OWNED BY "public"."student_payment_allocations"."id";



CREATE TABLE IF NOT EXISTS "public"."student_payments" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "or_number" character varying(255) NOT NULL,
    "amount" integer NOT NULL,
    "method" character varying(255) NOT NULL,
    "reference_no" character varying(255),
    "remarks" "text",
    "paid_at" timestamp(0) without time zone NOT NULL,
    "received_by" bigint,
    "cashier_drawer_session_id" bigint,
    "voided_at" timestamp(0) without time zone,
    "voided_by" bigint,
    "void_reason" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."student_payments" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_payments_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_payments_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_payments_id_seq" OWNED BY "public"."student_payments"."id";



CREATE TABLE IF NOT EXISTS "public"."student_report_cards" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "academic_year" character varying(255) NOT NULL,
    "section_id" bigint,
    "adviser_id" bigint,
    "general_average" numeric(5,2),
    "eosy_result" character varying(255),
    "back_subjects" character varying(255),
    "honors" character varying(255),
    "honors_eligibility" character varying(255),
    "honors_note" character varying(255),
    "remarks" "text",
    "sf9_path" character varying(255),
    "sf9_original_name" character varying(255),
    "status" character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    "submitted_at" timestamp(0) without time zone,
    "submitted_by" bigint,
    "reviewed_at" timestamp(0) without time zone,
    "reviewed_by" bigint,
    "published_at" timestamp(0) without time zone,
    "published_by" bigint,
    "returned_reason" "text",
    "returned_at" timestamp(0) without time zone,
    "returned_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "term" character varying(255) DEFAULT 'full_year'::character varying NOT NULL
);


ALTER TABLE "public"."student_report_cards" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_report_cards_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_report_cards_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_report_cards_id_seq" OWNED BY "public"."student_report_cards"."id";



CREATE TABLE IF NOT EXISTS "public"."student_withdrawals" (
    "id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "effective_date" "date" NOT NULL,
    "reason" character varying(255) NOT NULL,
    "destination_school" character varying(255),
    "letter_path" character varying(255),
    "letter_original_name" character varying(255),
    "charge_amount" integer DEFAULT 0 NOT NULL,
    "charge_percent" numeric(5,2) DEFAULT '0'::numeric NOT NULL,
    "charge_band" character varying(255),
    "charge_basis" character varying(255),
    "status" character varying(255) DEFAULT 'pending_clearance'::character varying NOT NULL,
    "outcome_status" character varying(255) DEFAULT 'withdrawn'::character varying NOT NULL,
    "previous_student_status" character varying(255) DEFAULT 'active'::character varying NOT NULL,
    "submitted_by" bigint,
    "submitted_at" timestamp(0) without time zone,
    "completed_by" bigint,
    "completed_at" timestamp(0) without time zone,
    "cancel_reason" "text",
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."student_withdrawals" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."student_withdrawals_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."student_withdrawals_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."student_withdrawals_id_seq" OWNED BY "public"."student_withdrawals"."id";



CREATE TABLE IF NOT EXISTS "public"."students" (
    "id" bigint NOT NULL,
    "admission_application_id" bigint,
    "student_no" character varying(255) NOT NULL,
    "lrn" character varying(255),
    "first_name" character varying(255) NOT NULL,
    "middle_name" character varying(255),
    "last_name" character varying(255) NOT NULL,
    "suffix" character varying(255),
    "date_of_birth" "date",
    "gender" character varying(255),
    "academic_year" character varying(255) NOT NULL,
    "grade_level" character varying(255) NOT NULL,
    "strand" character varying(255),
    "section_id" bigint,
    "enrollment_status" character varying(255) NOT NULL,
    "guardian_name" character varying(255),
    "guardian_relation" character varying(255),
    "guardian_mobile" character varying(255),
    "guardian_email" character varying(255),
    "address_street" character varying(255),
    "address_barangay" character varying(255),
    "address_city" character varying(255),
    "address_province" character varying(255),
    "address_zip" character varying(255),
    "user_id" bigint,
    "parent_user_id" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "officially_enrolled_at" timestamp(0) without time zone,
    "officialized_by" bigint,
    "student_status" character varying(255) DEFAULT 'active'::character varying NOT NULL,
    "enrollment_type" character varying(255),
    "eosy_status" character varying(255),
    "eosy_recorded_by" character varying(255),
    "eosy_recorded_at" timestamp(0) without time zone,
    "post_school_status" character varying(255),
    "sf10_status" character varying(255) DEFAULT 'not_on_file'::character varying NOT NULL,
    "sf10_note" "text",
    "place_of_birth" character varying(255),
    "nationality" character varying(255),
    "religion" character varying(255),
    "mother_tongue" character varying(255),
    "father_name" character varying(255),
    "father_occupation" character varying(255),
    "father_mobile" character varying(255),
    "mother_name" character varying(255),
    "mother_occupation" character varying(255),
    "mother_mobile" character varying(255),
    "parent_portal_opt_in" boolean,
    "ip_ethnic_group" character varying(255),
    "track" character varying(255),
    "shs_course" character varying(255),
    "term" character varying(255),
    "source" character varying(255) DEFAULT 'admission'::character varying NOT NULL
);


ALTER TABLE "public"."students" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."students_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."students_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."students_id_seq" OWNED BY "public"."students"."id";



CREATE TABLE IF NOT EXISTS "public"."system_backups" (
    "id" bigint NOT NULL,
    "reference" character varying(255) NOT NULL,
    "kind" character varying(255) DEFAULT 'manual'::character varying NOT NULL,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "disk" character varying(255) DEFAULT 'local'::character varying NOT NULL,
    "path" character varying(255),
    "size_bytes" bigint,
    "driver" character varying(255),
    "error" "text",
    "started_at" timestamp(0) without time zone,
    "finished_at" timestamp(0) without time zone,
    "verified_at" timestamp(0) without time zone,
    "verified_by" bigint,
    "created_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);


ALTER TABLE "public"."system_backups" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."system_backups_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."system_backups_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."system_backups_id_seq" OWNED BY "public"."system_backups"."id";



CREATE TABLE IF NOT EXISTS "public"."users" (
    "id" bigint NOT NULL,
    "name" character varying(255) NOT NULL,
    "email" character varying(255) NOT NULL,
    "email_verified_at" timestamp(0) without time zone,
    "password" character varying(255) NOT NULL,
    "remember_token" character varying(100),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "role" character varying(255),
    "department" character varying(255),
    "status" character varying(255) DEFAULT 'active'::character varying NOT NULL,
    "last_login_at" timestamp(0) without time zone,
    "staff_title" character varying(255),
    "must_change_password" boolean DEFAULT false NOT NULL,
    "password_changed_at" timestamp(0) without time zone,
    "teaching_grade_levels" json,
    "failed_login_attempts" smallint DEFAULT '0'::smallint NOT NULL,
    "last_failed_login_at" timestamp(0) without time zone,
    "two_factor_secret" "text",
    "two_factor_confirmed_at" timestamp(0) without time zone,
    "two_factor_recovery_codes" "text"
);


ALTER TABLE "public"."users" OWNER TO "postgres";


CREATE SEQUENCE IF NOT EXISTS "public"."users_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE "public"."users_id_seq" OWNER TO "postgres";


ALTER SEQUENCE "public"."users_id_seq" OWNED BY "public"."users"."id";



ALTER TABLE ONLY "public"."access_requests" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."access_requests_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."accounting_charge_payments" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."accounting_charge_payments_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."accounting_charges" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."accounting_charges_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."admission_applications" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."admission_applications_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."admission_assessments" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."admission_assessments_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."admission_documents" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."admission_documents_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."admission_payments" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."admission_payments_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."announcements" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."announcements_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."audit_logs" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."audit_logs_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."canteen_accounts" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."canteen_accounts_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."canteen_adjustment_requests" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."canteen_adjustment_requests_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."canteen_transactions" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."canteen_transactions_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."capabilities" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."capabilities_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."cashier_drawer_sessions" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."cashier_drawer_sessions_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."clearance_escalations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."clearance_escalations_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."data_correction_requests" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."data_correction_requests_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."document_reminders" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."document_reminders_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."document_request_events" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."document_request_events_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."document_requests" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."document_requests_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."document_requirements" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."document_requirements_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."enrollment_candidates" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."enrollment_candidates_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."enrollment_periods" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."enrollment_periods_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."failed_jobs" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."failed_jobs_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."fee_settings" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."fee_settings_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."grade_level_settings" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."grade_level_settings_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."guidance_cases" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."guidance_cases_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."guidance_requirements" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."guidance_requirements_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."guidance_sessions" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."guidance_sessions_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."jobs" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."jobs_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."learner_imports" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."learner_imports_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."library_accountabilities" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."library_accountabilities_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."library_loans" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."library_loans_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."library_materials" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."library_materials_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."migrations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."migrations_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."notification_settings" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."notification_settings_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."role_permissions" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."role_permissions_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."rollover_runs" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."rollover_runs_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."school_calendar_dates" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."school_calendar_dates_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."school_head_assignments" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."school_head_assignments_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."school_profiles" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."school_profiles_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."school_record_events" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."school_record_events_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."school_record_requests" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."school_record_requests_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."school_years" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."school_years_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."section_transfer_requests" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."section_transfer_requests_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."sections" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."sections_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."security_incident_events" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."security_incident_events_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."security_incidents" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."security_incidents_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."security_policies" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."security_policies_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_academic_records" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_academic_records_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_assessment_items" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_assessment_items_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_assessments" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_assessments_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_clearances" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_clearances_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_payment_allocations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_payment_allocations_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_payments" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_payments_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_report_cards" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_report_cards_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."student_withdrawals" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."student_withdrawals_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."students" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."students_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."system_backups" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."system_backups_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."users" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."users_id_seq"'::"regclass");



ALTER TABLE ONLY "public"."access_requests"
    ADD CONSTRAINT "access_requests_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."accounting_charge_payments"
    ADD CONSTRAINT "accounting_charge_payments_or_number_unique" UNIQUE ("or_number");



ALTER TABLE ONLY "public"."accounting_charge_payments"
    ADD CONSTRAINT "accounting_charge_payments_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."accounting_charges"
    ADD CONSTRAINT "accounting_charges_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."accounting_charges"
    ADD CONSTRAINT "accounting_charges_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."admission_applications"
    ADD CONSTRAINT "admission_applications_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."admission_applications"
    ADD CONSTRAINT "admission_applications_reference_code_unique" UNIQUE ("reference_code");



ALTER TABLE ONLY "public"."admission_assessments"
    ADD CONSTRAINT "admission_assessments_admission_application_id_unique" UNIQUE ("admission_application_id");



ALTER TABLE ONLY "public"."admission_assessments"
    ADD CONSTRAINT "admission_assessments_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_admission_application_id_doc_key_unique" UNIQUE ("admission_application_id", "doc_key");



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."admission_payments"
    ADD CONSTRAINT "admission_payments_or_number_unique" UNIQUE ("or_number");



ALTER TABLE ONLY "public"."admission_payments"
    ADD CONSTRAINT "admission_payments_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."announcements"
    ADD CONSTRAINT "announcements_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."audit_logs"
    ADD CONSTRAINT "audit_logs_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."cache_locks"
    ADD CONSTRAINT "cache_locks_pkey" PRIMARY KEY ("key");



ALTER TABLE ONLY "public"."cache"
    ADD CONSTRAINT "cache_pkey" PRIMARY KEY ("key");



ALTER TABLE ONLY "public"."canteen_accounts"
    ADD CONSTRAINT "canteen_accounts_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."canteen_accounts"
    ADD CONSTRAINT "canteen_accounts_student_id_academic_year_unique" UNIQUE ("student_id", "academic_year");



ALTER TABLE ONLY "public"."canteen_adjustment_requests"
    ADD CONSTRAINT "canteen_adjustment_requests_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."canteen_adjustment_requests"
    ADD CONSTRAINT "canteen_adjustment_requests_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."canteen_transactions"
    ADD CONSTRAINT "canteen_transactions_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."canteen_transactions"
    ADD CONSTRAINT "canteen_transactions_ticket_no_unique" UNIQUE ("ticket_no");



ALTER TABLE ONLY "public"."capabilities"
    ADD CONSTRAINT "capabilities_key_unique" UNIQUE ("key");



ALTER TABLE ONLY "public"."capabilities"
    ADD CONSTRAINT "capabilities_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."cashier_drawer_sessions"
    ADD CONSTRAINT "cashier_drawer_sessions_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."clearance_escalations"
    ADD CONSTRAINT "clearance_escalations_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."clearance_escalations"
    ADD CONSTRAINT "clearance_escalations_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."data_correction_requests"
    ADD CONSTRAINT "data_correction_requests_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."document_reminders"
    ADD CONSTRAINT "document_reminders_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."document_request_events"
    ADD CONSTRAINT "document_request_events_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."document_requests"
    ADD CONSTRAINT "document_requests_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."document_requests"
    ADD CONSTRAINT "document_requests_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."document_requirements"
    ADD CONSTRAINT "document_requirements_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."document_requirements"
    ADD CONSTRAINT "document_requirements_scope_unique" UNIQUE ("doc_key", "grade_level", "applicant_type");



ALTER TABLE ONLY "public"."enrollment_candidates"
    ADD CONSTRAINT "enrollment_candidates_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."enrollment_periods"
    ADD CONSTRAINT "enrollment_periods_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."enrollment_periods"
    ADD CONSTRAINT "enrollment_periods_school_year_id_period_key_unique" UNIQUE ("school_year_id", "period_key");



ALTER TABLE ONLY "public"."failed_jobs"
    ADD CONSTRAINT "failed_jobs_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."failed_jobs"
    ADD CONSTRAINT "failed_jobs_uuid_unique" UNIQUE ("uuid");



ALTER TABLE ONLY "public"."fee_settings"
    ADD CONSTRAINT "fee_settings_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."fee_settings"
    ADD CONSTRAINT "fee_settings_scope_unique" UNIQUE ("academic_year", "category", "scope_key");



ALTER TABLE ONLY "public"."grade_level_settings"
    ADD CONSTRAINT "grade_level_settings_grade_level_unique" UNIQUE ("grade_level");



ALTER TABLE ONLY "public"."grade_level_settings"
    ADD CONSTRAINT "grade_level_settings_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."guidance_cases"
    ADD CONSTRAINT "guidance_cases_case_no_unique" UNIQUE ("case_no");



ALTER TABLE ONLY "public"."guidance_cases"
    ADD CONSTRAINT "guidance_cases_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."guidance_requirements"
    ADD CONSTRAINT "guidance_requirements_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."guidance_sessions"
    ADD CONSTRAINT "guidance_sessions_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."job_batches"
    ADD CONSTRAINT "job_batches_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."jobs"
    ADD CONSTRAINT "jobs_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."learner_imports"
    ADD CONSTRAINT "learner_imports_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."learner_imports"
    ADD CONSTRAINT "learner_imports_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."library_accountabilities"
    ADD CONSTRAINT "library_accountabilities_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."library_accountabilities"
    ADD CONSTRAINT "library_accountabilities_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."library_loans"
    ADD CONSTRAINT "library_loans_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."library_materials"
    ADD CONSTRAINT "library_materials_accession_no_unique" UNIQUE ("accession_no");



ALTER TABLE ONLY "public"."library_materials"
    ADD CONSTRAINT "library_materials_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."migrations"
    ADD CONSTRAINT "migrations_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."notification_settings"
    ADD CONSTRAINT "notification_settings_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."notification_settings"
    ADD CONSTRAINT "notification_settings_setting_key_unique" UNIQUE ("setting_key");



ALTER TABLE ONLY "public"."password_reset_tokens"
    ADD CONSTRAINT "password_reset_tokens_pkey" PRIMARY KEY ("email");



ALTER TABLE ONLY "public"."role_permissions"
    ADD CONSTRAINT "role_permissions_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."role_permissions"
    ADD CONSTRAINT "role_permissions_role_capability_key_unique" UNIQUE ("role", "capability_key");



ALTER TABLE ONLY "public"."rollover_runs"
    ADD CONSTRAINT "rollover_runs_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."rollover_runs"
    ADD CONSTRAINT "rollover_runs_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."school_calendar_dates"
    ADD CONSTRAINT "school_calendar_dates_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."school_head_assignments"
    ADD CONSTRAINT "school_head_assignments_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."school_head_assignments"
    ADD CONSTRAINT "school_head_assignments_user_id_scope_unique" UNIQUE ("user_id", "scope");



ALTER TABLE ONLY "public"."school_profiles"
    ADD CONSTRAINT "school_profiles_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."school_record_events"
    ADD CONSTRAINT "school_record_events_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."school_record_requests"
    ADD CONSTRAINT "school_record_requests_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."school_record_requests"
    ADD CONSTRAINT "school_record_requests_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."school_years"
    ADD CONSTRAINT "school_years_academic_year_unique" UNIQUE ("academic_year");



ALTER TABLE ONLY "public"."school_years"
    ADD CONSTRAINT "school_years_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."section_transfer_requests"
    ADD CONSTRAINT "section_transfer_requests_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."sections"
    ADD CONSTRAINT "sections_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."security_incident_events"
    ADD CONSTRAINT "security_incident_events_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."security_incidents"
    ADD CONSTRAINT "security_incidents_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."security_incidents"
    ADD CONSTRAINT "security_incidents_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."security_policies"
    ADD CONSTRAINT "security_policies_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."sessions"
    ADD CONSTRAINT "sessions_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_academic_records"
    ADD CONSTRAINT "student_academic_records_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_academic_records"
    ADD CONSTRAINT "student_academic_records_student_id_school_year_unique" UNIQUE ("student_id", "school_year");



ALTER TABLE ONLY "public"."student_assessment_items"
    ADD CONSTRAINT "student_assessment_items_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_assessments"
    ADD CONSTRAINT "student_assessments_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_clearances"
    ADD CONSTRAINT "student_clearances_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_clearances"
    ADD CONSTRAINT "student_clearances_student_id_academic_year_department_unique" UNIQUE ("student_id", "academic_year", "department");



ALTER TABLE ONLY "public"."student_payment_allocations"
    ADD CONSTRAINT "student_payment_allocations_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_payments"
    ADD CONSTRAINT "student_payments_or_number_unique" UNIQUE ("or_number");



ALTER TABLE ONLY "public"."student_payments"
    ADD CONSTRAINT "student_payments_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_student_id_academic_year_term_unique" UNIQUE ("student_id", "academic_year", "term");



ALTER TABLE ONLY "public"."student_withdrawals"
    ADD CONSTRAINT "student_withdrawals_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."students"
    ADD CONSTRAINT "students_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."students"
    ADD CONSTRAINT "students_student_no_unique" UNIQUE ("student_no");



ALTER TABLE ONLY "public"."system_backups"
    ADD CONSTRAINT "system_backups_pkey" PRIMARY KEY ("id");



ALTER TABLE ONLY "public"."system_backups"
    ADD CONSTRAINT "system_backups_reference_unique" UNIQUE ("reference");



ALTER TABLE ONLY "public"."users"
    ADD CONSTRAINT "users_email_unique" UNIQUE ("email");



ALTER TABLE ONLY "public"."users"
    ADD CONSTRAINT "users_pkey" PRIMARY KEY ("id");



CREATE INDEX "accounting_charge_payments_accounting_charge_id_voided_at_index" ON "public"."accounting_charge_payments" USING "btree" ("accounting_charge_id", "voided_at");



CREATE INDEX "accounting_charges_origin_origin_id_index" ON "public"."accounting_charges" USING "btree" ("origin", "origin_id");



CREATE INDEX "accounting_charges_student_id_origin_index" ON "public"."accounting_charges" USING "btree" ("student_id", "origin");



CREATE INDEX "admission_applications_google_id_index" ON "public"."admission_applications" USING "btree" ("google_id");



CREATE INDEX "admission_applications_review_status_submitted_at_index" ON "public"."admission_applications" USING "btree" ("review_status", "submitted_at");



CREATE INDEX "admission_applications_status_submitted_at_index" ON "public"."admission_applications" USING "btree" ("status", "submitted_at");



CREATE INDEX "admission_documents_student_id_doc_key_index" ON "public"."admission_documents" USING "btree" ("student_id", "doc_key");



CREATE INDEX "admission_payments_admission_application_id_paid_at_index" ON "public"."admission_payments" USING "btree" ("admission_application_id", "paid_at");



CREATE INDEX "announcements_publish_on_show_until_index" ON "public"."announcements" USING "btree" ("publish_on", "show_until");



CREATE INDEX "cache_expiration_index" ON "public"."cache" USING "btree" ("expiration");



CREATE INDEX "cache_locks_expiration_index" ON "public"."cache_locks" USING "btree" ("expiration");



CREATE INDEX "canteen_accounts_academic_year_type_index" ON "public"."canteen_accounts" USING "btree" ("academic_year", "type");



CREATE INDEX "canteen_adjustment_requests_status_kind_index" ON "public"."canteen_adjustment_requests" USING "btree" ("status", "kind");



CREATE INDEX "canteen_adjustment_requests_student_id_status_index" ON "public"."canteen_adjustment_requests" USING "btree" ("student_id", "status");



CREATE INDEX "canteen_transactions_academic_year_transacted_at_index" ON "public"."canteen_transactions" USING "btree" ("academic_year", "transacted_at");



CREATE INDEX "canteen_transactions_canteen_account_id_voided_at_index" ON "public"."canteen_transactions" USING "btree" ("canteen_account_id", "voided_at");



CREATE INDEX "canteen_transactions_student_id_kind_index" ON "public"."canteen_transactions" USING "btree" ("student_id", "kind");



CREATE INDEX "cashier_drawer_sessions_business_date_status_index" ON "public"."cashier_drawer_sessions" USING "btree" ("business_date", "status");



CREATE INDEX "cashier_drawer_sessions_user_id_business_date_index" ON "public"."cashier_drawer_sessions" USING "btree" ("user_id", "business_date");



CREATE INDEX "clearance_escalations_department_status_index" ON "public"."clearance_escalations" USING "btree" ("department", "status");



CREATE INDEX "clearance_escalations_status_academic_year_index" ON "public"."clearance_escalations" USING "btree" ("status", "academic_year");



CREATE INDEX "clearance_escalations_student_id_status_index" ON "public"."clearance_escalations" USING "btree" ("student_id", "status");



CREATE INDEX "data_correction_requests_status_created_at_index" ON "public"."data_correction_requests" USING "btree" ("status", "created_at");



CREATE INDEX "data_correction_requests_student_id_field_key_status_index" ON "public"."data_correction_requests" USING "btree" ("student_id", "field_key", "status");



CREATE INDEX "document_reminders_student_id_sent_at_index" ON "public"."document_reminders" USING "btree" ("student_id", "sent_at");



CREATE INDEX "document_request_events_document_request_id_created_at_index" ON "public"."document_request_events" USING "btree" ("document_request_id", "created_at");



CREATE INDEX "document_requests_status_created_at_index" ON "public"."document_requests" USING "btree" ("status", "created_at");



CREATE INDEX "document_requests_student_id_status_index" ON "public"."document_requests" USING "btree" ("student_id", "status");



CREATE INDEX "enrollment_candidates_student_id_to_academic_year_index" ON "public"."enrollment_candidates" USING "btree" ("student_id", "to_academic_year");



CREATE INDEX "enrollment_candidates_to_academic_year_status_index" ON "public"."enrollment_candidates" USING "btree" ("to_academic_year", "status");



CREATE INDEX "guidance_cases_status_clearance_impact_index" ON "public"."guidance_cases" USING "btree" ("status", "clearance_impact");



CREATE INDEX "guidance_cases_student_id_status_index" ON "public"."guidance_cases" USING "btree" ("student_id", "status");



CREATE INDEX "guidance_requirements_kind_status_index" ON "public"."guidance_requirements" USING "btree" ("kind", "status");



CREATE INDEX "guidance_requirements_student_id_status_index" ON "public"."guidance_requirements" USING "btree" ("student_id", "status");



CREATE INDEX "guidance_sessions_student_id_session_date_index" ON "public"."guidance_sessions" USING "btree" ("student_id", "session_date");



CREATE INDEX "jobs_queue_index" ON "public"."jobs" USING "btree" ("queue");



CREATE INDEX "learner_imports_status_academic_year_index" ON "public"."learner_imports" USING "btree" ("status", "academic_year");



CREATE INDEX "library_accountabilities_kind_status_index" ON "public"."library_accountabilities" USING "btree" ("kind", "status");



CREATE INDEX "library_accountabilities_student_id_status_index" ON "public"."library_accountabilities" USING "btree" ("student_id", "status");



CREATE INDEX "library_loans_status_due_at_index" ON "public"."library_loans" USING "btree" ("status", "due_at");



CREATE INDEX "library_loans_student_id_status_index" ON "public"."library_loans" USING "btree" ("student_id", "status");



CREATE INDEX "library_materials_status_title_index" ON "public"."library_materials" USING "btree" ("status", "title");



CREATE INDEX "school_calendar_dates_academic_year_date_index" ON "public"."school_calendar_dates" USING "btree" ("academic_year", "date");



CREATE INDEX "school_record_events_school_record_request_id_created_at_index" ON "public"."school_record_events" USING "btree" ("school_record_request_id", "created_at");



CREATE INDEX "school_record_requests_direction_next_followup_at_index" ON "public"."school_record_requests" USING "btree" ("direction", "next_followup_at");



CREATE INDEX "school_record_requests_direction_status_index" ON "public"."school_record_requests" USING "btree" ("direction", "status");



CREATE INDEX "school_years_status_index" ON "public"."school_years" USING "btree" ("status");



CREATE INDEX "section_transfer_requests_status_created_at_index" ON "public"."section_transfer_requests" USING "btree" ("status", "created_at");



CREATE INDEX "section_transfer_requests_student_id_status_index" ON "public"."section_transfer_requests" USING "btree" ("student_id", "status");



CREATE UNIQUE INDEX "sections_year_grade_strand_name_unique" ON "public"."sections" USING "btree" ("academic_year", "grade_level", "strand", "name") NULLS NOT DISTINCT;



CREATE INDEX "security_incidents_status_discovered_at_index" ON "public"."security_incidents" USING "btree" ("status", "discovered_at");



CREATE INDEX "sessions_last_activity_index" ON "public"."sessions" USING "btree" ("last_activity");



CREATE INDEX "sessions_user_id_index" ON "public"."sessions" USING "btree" ("user_id");



CREATE INDEX "student_assessment_items_student_assessment_id_index" ON "public"."student_assessment_items" USING "btree" ("student_assessment_id");



CREATE INDEX "student_assessments_academic_year_status_index" ON "public"."student_assessments" USING "btree" ("academic_year", "status");



CREATE INDEX "student_assessments_student_id_academic_year_index" ON "public"."student_assessments" USING "btree" ("student_id", "academic_year");



CREATE INDEX "student_payment_allocations_student_assessment_item_id_index" ON "public"."student_payment_allocations" USING "btree" ("student_assessment_item_id");



CREATE INDEX "student_payment_allocations_student_payment_id_index" ON "public"."student_payment_allocations" USING "btree" ("student_payment_id");



CREATE INDEX "student_payments_academic_year_paid_at_index" ON "public"."student_payments" USING "btree" ("academic_year", "paid_at");



CREATE INDEX "student_payments_student_id_voided_at_index" ON "public"."student_payments" USING "btree" ("student_id", "voided_at");



CREATE INDEX "student_report_cards_academic_year_status_index" ON "public"."student_report_cards" USING "btree" ("academic_year", "status");



CREATE INDEX "student_report_cards_adviser_id_academic_year_index" ON "public"."student_report_cards" USING "btree" ("adviser_id", "academic_year");



CREATE INDEX "student_withdrawals_student_id_status_index" ON "public"."student_withdrawals" USING "btree" ("student_id", "status");



CREATE INDEX "students_academic_year_grade_level_section_id_index" ON "public"."students" USING "btree" ("academic_year", "grade_level", "section_id");



CREATE INDEX "system_backups_status_created_at_index" ON "public"."system_backups" USING "btree" ("status", "created_at");



CREATE INDEX "users_role_index" ON "public"."users" USING "btree" ("role");



ALTER TABLE ONLY "public"."access_requests"
    ADD CONSTRAINT "access_requests_resolved_by_id_foreign" FOREIGN KEY ("resolved_by_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."access_requests"
    ADD CONSTRAINT "access_requests_subject_user_id_foreign" FOREIGN KEY ("subject_user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."accounting_charge_payments"
    ADD CONSTRAINT "accounting_charge_payments_accounting_charge_id_foreign" FOREIGN KEY ("accounting_charge_id") REFERENCES "public"."accounting_charges"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."accounting_charge_payments"
    ADD CONSTRAINT "accounting_charge_payments_received_by_foreign" FOREIGN KEY ("received_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."accounting_charge_payments"
    ADD CONSTRAINT "accounting_charge_payments_voided_by_foreign" FOREIGN KEY ("voided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."accounting_charges"
    ADD CONSTRAINT "accounting_charges_posted_by_foreign" FOREIGN KEY ("posted_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."accounting_charges"
    ADD CONSTRAINT "accounting_charges_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."accounting_charges"
    ADD CONSTRAINT "accounting_charges_voided_by_foreign" FOREIGN KEY ("voided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."accounting_charges"
    ADD CONSTRAINT "accounting_charges_waived_by_foreign" FOREIGN KEY ("waived_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_applications"
    ADD CONSTRAINT "admission_applications_parent_user_id_foreign" FOREIGN KEY ("parent_user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_applications"
    ADD CONSTRAINT "admission_applications_reviewed_by_foreign" FOREIGN KEY ("reviewed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_applications"
    ADD CONSTRAINT "admission_applications_student_user_id_foreign" FOREIGN KEY ("student_user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_applications"
    ADD CONSTRAINT "admission_applications_walked_in_by_foreign" FOREIGN KEY ("walked_in_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_assessments"
    ADD CONSTRAINT "admission_assessments_admission_application_id_foreign" FOREIGN KEY ("admission_application_id") REFERENCES "public"."admission_applications"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."admission_assessments"
    ADD CONSTRAINT "admission_assessments_assessed_by_foreign" FOREIGN KEY ("assessed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_assessments"
    ADD CONSTRAINT "admission_assessments_cleared_by_foreign" FOREIGN KEY ("cleared_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_admission_application_id_foreign" FOREIGN KEY ("admission_application_id") REFERENCES "public"."admission_applications"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_adviser_presented_by_foreign" FOREIGN KEY ("adviser_presented_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_received_by_foreign" FOREIGN KEY ("received_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_to_follow_deadline_set_by_foreign" FOREIGN KEY ("to_follow_deadline_set_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_documents"
    ADD CONSTRAINT "admission_documents_verified_by_foreign" FOREIGN KEY ("verified_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_payments"
    ADD CONSTRAINT "admission_payments_admission_application_id_foreign" FOREIGN KEY ("admission_application_id") REFERENCES "public"."admission_applications"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."admission_payments"
    ADD CONSTRAINT "admission_payments_admission_assessment_id_foreign" FOREIGN KEY ("admission_assessment_id") REFERENCES "public"."admission_assessments"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."admission_payments"
    ADD CONSTRAINT "admission_payments_recorded_by_foreign" FOREIGN KEY ("recorded_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."announcements"
    ADD CONSTRAINT "announcements_created_by_foreign" FOREIGN KEY ("created_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."announcements"
    ADD CONSTRAINT "announcements_school_calendar_date_id_foreign" FOREIGN KEY ("school_calendar_date_id") REFERENCES "public"."school_calendar_dates"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."audit_logs"
    ADD CONSTRAINT "audit_logs_actor_id_foreign" FOREIGN KEY ("actor_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."canteen_accounts"
    ADD CONSTRAINT "canteen_accounts_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."canteen_adjustment_requests"
    ADD CONSTRAINT "canteen_adjustment_requests_canteen_account_id_foreign" FOREIGN KEY ("canteen_account_id") REFERENCES "public"."canteen_accounts"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."canteen_adjustment_requests"
    ADD CONSTRAINT "canteen_adjustment_requests_canteen_transaction_id_foreign" FOREIGN KEY ("canteen_transaction_id") REFERENCES "public"."canteen_transactions"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."canteen_adjustment_requests"
    ADD CONSTRAINT "canteen_adjustment_requests_decided_by_foreign" FOREIGN KEY ("decided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."canteen_adjustment_requests"
    ADD CONSTRAINT "canteen_adjustment_requests_requested_by_foreign" FOREIGN KEY ("requested_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."canteen_adjustment_requests"
    ADD CONSTRAINT "canteen_adjustment_requests_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."canteen_transactions"
    ADD CONSTRAINT "canteen_transactions_accounting_charge_id_foreign" FOREIGN KEY ("accounting_charge_id") REFERENCES "public"."accounting_charges"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."canteen_transactions"
    ADD CONSTRAINT "canteen_transactions_canteen_account_id_foreign" FOREIGN KEY ("canteen_account_id") REFERENCES "public"."canteen_accounts"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."canteen_transactions"
    ADD CONSTRAINT "canteen_transactions_posted_by_foreign" FOREIGN KEY ("posted_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."canteen_transactions"
    ADD CONSTRAINT "canteen_transactions_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."canteen_transactions"
    ADD CONSTRAINT "canteen_transactions_voided_by_foreign" FOREIGN KEY ("voided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."cashier_drawer_sessions"
    ADD CONSTRAINT "cashier_drawer_sessions_reviewed_by_foreign" FOREIGN KEY ("reviewed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."cashier_drawer_sessions"
    ADD CONSTRAINT "cashier_drawer_sessions_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."clearance_escalations"
    ADD CONSTRAINT "clearance_escalations_decided_by_foreign" FOREIGN KEY ("decided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."clearance_escalations"
    ADD CONSTRAINT "clearance_escalations_requested_by_foreign" FOREIGN KEY ("requested_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."clearance_escalations"
    ADD CONSTRAINT "clearance_escalations_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."data_correction_requests"
    ADD CONSTRAINT "data_correction_requests_decided_by_foreign" FOREIGN KEY ("decided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."data_correction_requests"
    ADD CONSTRAINT "data_correction_requests_requested_by_foreign" FOREIGN KEY ("requested_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."data_correction_requests"
    ADD CONSTRAINT "data_correction_requests_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."document_reminders"
    ADD CONSTRAINT "document_reminders_admission_application_id_foreign" FOREIGN KEY ("admission_application_id") REFERENCES "public"."admission_applications"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_reminders"
    ADD CONSTRAINT "document_reminders_admission_document_id_foreign" FOREIGN KEY ("admission_document_id") REFERENCES "public"."admission_documents"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_reminders"
    ADD CONSTRAINT "document_reminders_sent_by_foreign" FOREIGN KEY ("sent_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_reminders"
    ADD CONSTRAINT "document_reminders_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_request_events"
    ADD CONSTRAINT "document_request_events_actor_id_foreign" FOREIGN KEY ("actor_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_request_events"
    ADD CONSTRAINT "document_request_events_document_request_id_foreign" FOREIGN KEY ("document_request_id") REFERENCES "public"."document_requests"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."document_requests"
    ADD CONSTRAINT "document_requests_overridden_by_foreign" FOREIGN KEY ("overridden_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_requests"
    ADD CONSTRAINT "document_requests_released_by_foreign" FOREIGN KEY ("released_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_requests"
    ADD CONSTRAINT "document_requests_requested_by_foreign" FOREIGN KEY ("requested_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."document_requests"
    ADD CONSTRAINT "document_requests_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."enrollment_candidates"
    ADD CONSTRAINT "enrollment_candidates_created_by_foreign" FOREIGN KEY ("created_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."enrollment_candidates"
    ADD CONSTRAINT "enrollment_candidates_finalized_by_foreign" FOREIGN KEY ("finalized_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."enrollment_candidates"
    ADD CONSTRAINT "enrollment_candidates_intent_confirmed_by_foreign" FOREIGN KEY ("intent_confirmed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."enrollment_candidates"
    ADD CONSTRAINT "enrollment_candidates_section_id_foreign" FOREIGN KEY ("section_id") REFERENCES "public"."sections"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."enrollment_candidates"
    ADD CONSTRAINT "enrollment_candidates_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."enrollment_periods"
    ADD CONSTRAINT "enrollment_periods_school_year_id_foreign" FOREIGN KEY ("school_year_id") REFERENCES "public"."school_years"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."fee_settings"
    ADD CONSTRAINT "fee_settings_updated_by_foreign" FOREIGN KEY ("updated_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."guidance_cases"
    ADD CONSTRAINT "guidance_cases_counselor_id_foreign" FOREIGN KEY ("counselor_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."guidance_cases"
    ADD CONSTRAINT "guidance_cases_resolved_by_foreign" FOREIGN KEY ("resolved_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."guidance_cases"
    ADD CONSTRAINT "guidance_cases_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."guidance_requirements"
    ADD CONSTRAINT "guidance_requirements_completed_by_foreign" FOREIGN KEY ("completed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."guidance_requirements"
    ADD CONSTRAINT "guidance_requirements_guidance_case_id_foreign" FOREIGN KEY ("guidance_case_id") REFERENCES "public"."guidance_cases"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."guidance_requirements"
    ADD CONSTRAINT "guidance_requirements_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."guidance_sessions"
    ADD CONSTRAINT "guidance_sessions_counselor_id_foreign" FOREIGN KEY ("counselor_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."guidance_sessions"
    ADD CONSTRAINT "guidance_sessions_guidance_case_id_foreign" FOREIGN KEY ("guidance_case_id") REFERENCES "public"."guidance_cases"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."guidance_sessions"
    ADD CONSTRAINT "guidance_sessions_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."learner_imports"
    ADD CONSTRAINT "learner_imports_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."library_accountabilities"
    ADD CONSTRAINT "library_accountabilities_library_loan_id_foreign" FOREIGN KEY ("library_loan_id") REFERENCES "public"."library_loans"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."library_accountabilities"
    ADD CONSTRAINT "library_accountabilities_raised_by_foreign" FOREIGN KEY ("raised_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."library_accountabilities"
    ADD CONSTRAINT "library_accountabilities_resolved_by_foreign" FOREIGN KEY ("resolved_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."library_accountabilities"
    ADD CONSTRAINT "library_accountabilities_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."library_loans"
    ADD CONSTRAINT "library_loans_issued_by_foreign" FOREIGN KEY ("issued_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."library_loans"
    ADD CONSTRAINT "library_loans_library_material_id_foreign" FOREIGN KEY ("library_material_id") REFERENCES "public"."library_materials"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."library_loans"
    ADD CONSTRAINT "library_loans_received_by_foreign" FOREIGN KEY ("received_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."library_loans"
    ADD CONSTRAINT "library_loans_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."notification_settings"
    ADD CONSTRAINT "notification_settings_updated_by_foreign" FOREIGN KEY ("updated_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."role_permissions"
    ADD CONSTRAINT "role_permissions_capability_key_foreign" FOREIGN KEY ("capability_key") REFERENCES "public"."capabilities"("key") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."rollover_runs"
    ADD CONSTRAINT "rollover_runs_reversed_by_foreign" FOREIGN KEY ("reversed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."rollover_runs"
    ADD CONSTRAINT "rollover_runs_run_by_foreign" FOREIGN KEY ("run_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."school_calendar_dates"
    ADD CONSTRAINT "school_calendar_dates_created_by_foreign" FOREIGN KEY ("created_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."school_head_assignments"
    ADD CONSTRAINT "school_head_assignments_assigned_by_foreign" FOREIGN KEY ("assigned_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."school_head_assignments"
    ADD CONSTRAINT "school_head_assignments_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."school_profiles"
    ADD CONSTRAINT "school_profiles_updated_by_foreign" FOREIGN KEY ("updated_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."school_record_events"
    ADD CONSTRAINT "school_record_events_actor_id_foreign" FOREIGN KEY ("actor_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."school_record_events"
    ADD CONSTRAINT "school_record_events_school_record_request_id_foreign" FOREIGN KEY ("school_record_request_id") REFERENCES "public"."school_record_requests"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."school_record_requests"
    ADD CONSTRAINT "school_record_requests_created_by_foreign" FOREIGN KEY ("created_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."school_record_requests"
    ADD CONSTRAINT "school_record_requests_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."school_years"
    ADD CONSTRAINT "school_years_updated_by_foreign" FOREIGN KEY ("updated_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."section_transfer_requests"
    ADD CONSTRAINT "section_transfer_requests_decided_by_foreign" FOREIGN KEY ("decided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."section_transfer_requests"
    ADD CONSTRAINT "section_transfer_requests_from_section_id_foreign" FOREIGN KEY ("from_section_id") REFERENCES "public"."sections"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."section_transfer_requests"
    ADD CONSTRAINT "section_transfer_requests_requested_by_foreign" FOREIGN KEY ("requested_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."section_transfer_requests"
    ADD CONSTRAINT "section_transfer_requests_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."section_transfer_requests"
    ADD CONSTRAINT "section_transfer_requests_to_section_id_foreign" FOREIGN KEY ("to_section_id") REFERENCES "public"."sections"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."sections"
    ADD CONSTRAINT "sections_adviser_id_foreign" FOREIGN KEY ("adviser_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."sections"
    ADD CONSTRAINT "sections_finalized_by_foreign" FOREIGN KEY ("finalized_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."security_incident_events"
    ADD CONSTRAINT "security_incident_events_actor_id_foreign" FOREIGN KEY ("actor_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."security_incident_events"
    ADD CONSTRAINT "security_incident_events_security_incident_id_foreign" FOREIGN KEY ("security_incident_id") REFERENCES "public"."security_incidents"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."security_incidents"
    ADD CONSTRAINT "security_incidents_notifiability_decided_by_foreign" FOREIGN KEY ("notifiability_decided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."security_incidents"
    ADD CONSTRAINT "security_incidents_reported_by_foreign" FOREIGN KEY ("reported_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."security_policies"
    ADD CONSTRAINT "security_policies_updated_by_foreign" FOREIGN KEY ("updated_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_academic_records"
    ADD CONSTRAINT "student_academic_records_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_assessment_items"
    ADD CONSTRAINT "student_assessment_items_student_assessment_id_foreign" FOREIGN KEY ("student_assessment_id") REFERENCES "public"."student_assessments"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_assessments"
    ADD CONSTRAINT "student_assessments_assessed_by_foreign" FOREIGN KEY ("assessed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_assessments"
    ADD CONSTRAINT "student_assessments_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_assessments"
    ADD CONSTRAINT "student_assessments_voided_by_foreign" FOREIGN KEY ("voided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_clearances"
    ADD CONSTRAINT "student_clearances_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_clearances"
    ADD CONSTRAINT "student_clearances_updated_by_foreign" FOREIGN KEY ("updated_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_payment_allocations"
    ADD CONSTRAINT "student_payment_allocations_student_assessment_item_id_foreign" FOREIGN KEY ("student_assessment_item_id") REFERENCES "public"."student_assessment_items"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_payment_allocations"
    ADD CONSTRAINT "student_payment_allocations_student_payment_id_foreign" FOREIGN KEY ("student_payment_id") REFERENCES "public"."student_payments"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_payments"
    ADD CONSTRAINT "student_payments_received_by_foreign" FOREIGN KEY ("received_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_payments"
    ADD CONSTRAINT "student_payments_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_payments"
    ADD CONSTRAINT "student_payments_voided_by_foreign" FOREIGN KEY ("voided_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_adviser_id_foreign" FOREIGN KEY ("adviser_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_published_by_foreign" FOREIGN KEY ("published_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_returned_by_foreign" FOREIGN KEY ("returned_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_reviewed_by_foreign" FOREIGN KEY ("reviewed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_section_id_foreign" FOREIGN KEY ("section_id") REFERENCES "public"."sections"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_report_cards"
    ADD CONSTRAINT "student_report_cards_submitted_by_foreign" FOREIGN KEY ("submitted_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_withdrawals"
    ADD CONSTRAINT "student_withdrawals_completed_by_foreign" FOREIGN KEY ("completed_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."student_withdrawals"
    ADD CONSTRAINT "student_withdrawals_student_id_foreign" FOREIGN KEY ("student_id") REFERENCES "public"."students"("id") ON DELETE CASCADE;



ALTER TABLE ONLY "public"."student_withdrawals"
    ADD CONSTRAINT "student_withdrawals_submitted_by_foreign" FOREIGN KEY ("submitted_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."students"
    ADD CONSTRAINT "students_admission_application_id_foreign" FOREIGN KEY ("admission_application_id") REFERENCES "public"."admission_applications"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."students"
    ADD CONSTRAINT "students_officialized_by_foreign" FOREIGN KEY ("officialized_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."students"
    ADD CONSTRAINT "students_parent_user_id_foreign" FOREIGN KEY ("parent_user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."students"
    ADD CONSTRAINT "students_section_id_foreign" FOREIGN KEY ("section_id") REFERENCES "public"."sections"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."students"
    ADD CONSTRAINT "students_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."system_backups"
    ADD CONSTRAINT "system_backups_created_by_foreign" FOREIGN KEY ("created_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE ONLY "public"."system_backups"
    ADD CONSTRAINT "system_backups_verified_by_foreign" FOREIGN KEY ("verified_by") REFERENCES "public"."users"("id") ON DELETE SET NULL;



ALTER TABLE "public"."access_requests" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."accounting_charge_payments" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."accounting_charges" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."admission_applications" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."admission_assessments" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."admission_documents" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."admission_payments" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."announcements" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."audit_logs" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."cache" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."cache_locks" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."canteen_accounts" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."canteen_adjustment_requests" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."canteen_transactions" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."capabilities" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."cashier_drawer_sessions" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."clearance_escalations" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."data_correction_requests" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."document_reminders" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."document_request_events" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."document_requests" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."document_requirements" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."enrollment_candidates" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."enrollment_periods" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."failed_jobs" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."fee_settings" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."grade_level_settings" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."guidance_cases" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."guidance_requirements" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."guidance_sessions" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."job_batches" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."jobs" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."learner_imports" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."library_accountabilities" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."library_loans" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."library_materials" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."migrations" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."notification_settings" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."password_reset_tokens" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."role_permissions" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."rollover_runs" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."school_calendar_dates" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."school_head_assignments" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."school_profiles" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."school_record_events" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."school_record_requests" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."school_years" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."section_transfer_requests" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."sections" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."security_incident_events" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."security_incidents" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."security_policies" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."sessions" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_academic_records" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_assessment_items" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_assessments" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_clearances" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_payment_allocations" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_payments" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_report_cards" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."student_withdrawals" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."students" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."system_backups" ENABLE ROW LEVEL SECURITY;


ALTER TABLE "public"."users" ENABLE ROW LEVEL SECURITY;




ALTER PUBLICATION "supabase_realtime" OWNER TO "postgres";


GRANT USAGE ON SCHEMA "public" TO "postgres";
GRANT USAGE ON SCHEMA "public" TO "anon";
GRANT USAGE ON SCHEMA "public" TO "authenticated";
GRANT USAGE ON SCHEMA "public" TO "service_role";





































































































































































GRANT ALL ON TABLE "public"."access_requests" TO "anon";
GRANT ALL ON TABLE "public"."access_requests" TO "authenticated";
GRANT ALL ON TABLE "public"."access_requests" TO "service_role";



GRANT ALL ON SEQUENCE "public"."access_requests_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."access_requests_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."access_requests_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."accounting_charge_payments" TO "anon";
GRANT ALL ON TABLE "public"."accounting_charge_payments" TO "authenticated";
GRANT ALL ON TABLE "public"."accounting_charge_payments" TO "service_role";



GRANT ALL ON SEQUENCE "public"."accounting_charge_payments_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."accounting_charge_payments_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."accounting_charge_payments_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."accounting_charges" TO "anon";
GRANT ALL ON TABLE "public"."accounting_charges" TO "authenticated";
GRANT ALL ON TABLE "public"."accounting_charges" TO "service_role";



GRANT ALL ON SEQUENCE "public"."accounting_charges_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."accounting_charges_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."accounting_charges_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."admission_applications" TO "anon";
GRANT ALL ON TABLE "public"."admission_applications" TO "authenticated";
GRANT ALL ON TABLE "public"."admission_applications" TO "service_role";



GRANT ALL ON SEQUENCE "public"."admission_applications_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."admission_applications_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."admission_applications_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."admission_assessments" TO "anon";
GRANT ALL ON TABLE "public"."admission_assessments" TO "authenticated";
GRANT ALL ON TABLE "public"."admission_assessments" TO "service_role";



GRANT ALL ON SEQUENCE "public"."admission_assessments_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."admission_assessments_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."admission_assessments_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."admission_documents" TO "anon";
GRANT ALL ON TABLE "public"."admission_documents" TO "authenticated";
GRANT ALL ON TABLE "public"."admission_documents" TO "service_role";



GRANT ALL ON SEQUENCE "public"."admission_documents_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."admission_documents_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."admission_documents_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."admission_payments" TO "anon";
GRANT ALL ON TABLE "public"."admission_payments" TO "authenticated";
GRANT ALL ON TABLE "public"."admission_payments" TO "service_role";



GRANT ALL ON SEQUENCE "public"."admission_payments_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."admission_payments_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."admission_payments_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."announcements" TO "anon";
GRANT ALL ON TABLE "public"."announcements" TO "authenticated";
GRANT ALL ON TABLE "public"."announcements" TO "service_role";



GRANT ALL ON SEQUENCE "public"."announcements_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."announcements_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."announcements_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."audit_logs" TO "anon";
GRANT ALL ON TABLE "public"."audit_logs" TO "authenticated";
GRANT ALL ON TABLE "public"."audit_logs" TO "service_role";



GRANT ALL ON SEQUENCE "public"."audit_logs_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."audit_logs_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."audit_logs_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."cache" TO "anon";
GRANT ALL ON TABLE "public"."cache" TO "authenticated";
GRANT ALL ON TABLE "public"."cache" TO "service_role";



GRANT ALL ON TABLE "public"."cache_locks" TO "anon";
GRANT ALL ON TABLE "public"."cache_locks" TO "authenticated";
GRANT ALL ON TABLE "public"."cache_locks" TO "service_role";



GRANT ALL ON TABLE "public"."canteen_accounts" TO "anon";
GRANT ALL ON TABLE "public"."canteen_accounts" TO "authenticated";
GRANT ALL ON TABLE "public"."canteen_accounts" TO "service_role";



GRANT ALL ON SEQUENCE "public"."canteen_accounts_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."canteen_accounts_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."canteen_accounts_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."canteen_adjustment_requests" TO "anon";
GRANT ALL ON TABLE "public"."canteen_adjustment_requests" TO "authenticated";
GRANT ALL ON TABLE "public"."canteen_adjustment_requests" TO "service_role";



GRANT ALL ON SEQUENCE "public"."canteen_adjustment_requests_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."canteen_adjustment_requests_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."canteen_adjustment_requests_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."canteen_transactions" TO "anon";
GRANT ALL ON TABLE "public"."canteen_transactions" TO "authenticated";
GRANT ALL ON TABLE "public"."canteen_transactions" TO "service_role";



GRANT ALL ON SEQUENCE "public"."canteen_transactions_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."canteen_transactions_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."canteen_transactions_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."capabilities" TO "anon";
GRANT ALL ON TABLE "public"."capabilities" TO "authenticated";
GRANT ALL ON TABLE "public"."capabilities" TO "service_role";



GRANT ALL ON SEQUENCE "public"."capabilities_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."capabilities_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."capabilities_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."cashier_drawer_sessions" TO "anon";
GRANT ALL ON TABLE "public"."cashier_drawer_sessions" TO "authenticated";
GRANT ALL ON TABLE "public"."cashier_drawer_sessions" TO "service_role";



GRANT ALL ON SEQUENCE "public"."cashier_drawer_sessions_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."cashier_drawer_sessions_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."cashier_drawer_sessions_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."clearance_escalations" TO "anon";
GRANT ALL ON TABLE "public"."clearance_escalations" TO "authenticated";
GRANT ALL ON TABLE "public"."clearance_escalations" TO "service_role";



GRANT ALL ON SEQUENCE "public"."clearance_escalations_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."clearance_escalations_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."clearance_escalations_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."data_correction_requests" TO "anon";
GRANT ALL ON TABLE "public"."data_correction_requests" TO "authenticated";
GRANT ALL ON TABLE "public"."data_correction_requests" TO "service_role";



GRANT ALL ON SEQUENCE "public"."data_correction_requests_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."data_correction_requests_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."data_correction_requests_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."document_reminders" TO "anon";
GRANT ALL ON TABLE "public"."document_reminders" TO "authenticated";
GRANT ALL ON TABLE "public"."document_reminders" TO "service_role";



GRANT ALL ON SEQUENCE "public"."document_reminders_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."document_reminders_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."document_reminders_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."document_request_events" TO "anon";
GRANT ALL ON TABLE "public"."document_request_events" TO "authenticated";
GRANT ALL ON TABLE "public"."document_request_events" TO "service_role";



GRANT ALL ON SEQUENCE "public"."document_request_events_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."document_request_events_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."document_request_events_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."document_requests" TO "anon";
GRANT ALL ON TABLE "public"."document_requests" TO "authenticated";
GRANT ALL ON TABLE "public"."document_requests" TO "service_role";



GRANT ALL ON SEQUENCE "public"."document_requests_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."document_requests_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."document_requests_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."document_requirements" TO "anon";
GRANT ALL ON TABLE "public"."document_requirements" TO "authenticated";
GRANT ALL ON TABLE "public"."document_requirements" TO "service_role";



GRANT ALL ON SEQUENCE "public"."document_requirements_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."document_requirements_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."document_requirements_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."enrollment_candidates" TO "anon";
GRANT ALL ON TABLE "public"."enrollment_candidates" TO "authenticated";
GRANT ALL ON TABLE "public"."enrollment_candidates" TO "service_role";



GRANT ALL ON SEQUENCE "public"."enrollment_candidates_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."enrollment_candidates_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."enrollment_candidates_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."enrollment_periods" TO "anon";
GRANT ALL ON TABLE "public"."enrollment_periods" TO "authenticated";
GRANT ALL ON TABLE "public"."enrollment_periods" TO "service_role";



GRANT ALL ON SEQUENCE "public"."enrollment_periods_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."enrollment_periods_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."enrollment_periods_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."failed_jobs" TO "anon";
GRANT ALL ON TABLE "public"."failed_jobs" TO "authenticated";
GRANT ALL ON TABLE "public"."failed_jobs" TO "service_role";



GRANT ALL ON SEQUENCE "public"."failed_jobs_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."failed_jobs_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."failed_jobs_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."fee_settings" TO "anon";
GRANT ALL ON TABLE "public"."fee_settings" TO "authenticated";
GRANT ALL ON TABLE "public"."fee_settings" TO "service_role";



GRANT ALL ON SEQUENCE "public"."fee_settings_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."fee_settings_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."fee_settings_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."grade_level_settings" TO "anon";
GRANT ALL ON TABLE "public"."grade_level_settings" TO "authenticated";
GRANT ALL ON TABLE "public"."grade_level_settings" TO "service_role";



GRANT ALL ON SEQUENCE "public"."grade_level_settings_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."grade_level_settings_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."grade_level_settings_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."guidance_cases" TO "anon";
GRANT ALL ON TABLE "public"."guidance_cases" TO "authenticated";
GRANT ALL ON TABLE "public"."guidance_cases" TO "service_role";



GRANT ALL ON SEQUENCE "public"."guidance_cases_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."guidance_cases_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."guidance_cases_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."guidance_requirements" TO "anon";
GRANT ALL ON TABLE "public"."guidance_requirements" TO "authenticated";
GRANT ALL ON TABLE "public"."guidance_requirements" TO "service_role";



GRANT ALL ON SEQUENCE "public"."guidance_requirements_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."guidance_requirements_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."guidance_requirements_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."guidance_sessions" TO "anon";
GRANT ALL ON TABLE "public"."guidance_sessions" TO "authenticated";
GRANT ALL ON TABLE "public"."guidance_sessions" TO "service_role";



GRANT ALL ON SEQUENCE "public"."guidance_sessions_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."guidance_sessions_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."guidance_sessions_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."job_batches" TO "anon";
GRANT ALL ON TABLE "public"."job_batches" TO "authenticated";
GRANT ALL ON TABLE "public"."job_batches" TO "service_role";



GRANT ALL ON TABLE "public"."jobs" TO "anon";
GRANT ALL ON TABLE "public"."jobs" TO "authenticated";
GRANT ALL ON TABLE "public"."jobs" TO "service_role";



GRANT ALL ON SEQUENCE "public"."jobs_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."jobs_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."jobs_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."learner_imports" TO "anon";
GRANT ALL ON TABLE "public"."learner_imports" TO "authenticated";
GRANT ALL ON TABLE "public"."learner_imports" TO "service_role";



GRANT ALL ON SEQUENCE "public"."learner_imports_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."learner_imports_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."learner_imports_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."library_accountabilities" TO "anon";
GRANT ALL ON TABLE "public"."library_accountabilities" TO "authenticated";
GRANT ALL ON TABLE "public"."library_accountabilities" TO "service_role";



GRANT ALL ON SEQUENCE "public"."library_accountabilities_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."library_accountabilities_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."library_accountabilities_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."library_loans" TO "anon";
GRANT ALL ON TABLE "public"."library_loans" TO "authenticated";
GRANT ALL ON TABLE "public"."library_loans" TO "service_role";



GRANT ALL ON SEQUENCE "public"."library_loans_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."library_loans_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."library_loans_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."library_materials" TO "anon";
GRANT ALL ON TABLE "public"."library_materials" TO "authenticated";
GRANT ALL ON TABLE "public"."library_materials" TO "service_role";



GRANT ALL ON SEQUENCE "public"."library_materials_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."library_materials_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."library_materials_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."migrations" TO "anon";
GRANT ALL ON TABLE "public"."migrations" TO "authenticated";
GRANT ALL ON TABLE "public"."migrations" TO "service_role";



GRANT ALL ON SEQUENCE "public"."migrations_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."migrations_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."migrations_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."notification_settings" TO "anon";
GRANT ALL ON TABLE "public"."notification_settings" TO "authenticated";
GRANT ALL ON TABLE "public"."notification_settings" TO "service_role";



GRANT ALL ON SEQUENCE "public"."notification_settings_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."notification_settings_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."notification_settings_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."password_reset_tokens" TO "anon";
GRANT ALL ON TABLE "public"."password_reset_tokens" TO "authenticated";
GRANT ALL ON TABLE "public"."password_reset_tokens" TO "service_role";



GRANT ALL ON TABLE "public"."role_permissions" TO "anon";
GRANT ALL ON TABLE "public"."role_permissions" TO "authenticated";
GRANT ALL ON TABLE "public"."role_permissions" TO "service_role";



GRANT ALL ON SEQUENCE "public"."role_permissions_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."role_permissions_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."role_permissions_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."rollover_runs" TO "anon";
GRANT ALL ON TABLE "public"."rollover_runs" TO "authenticated";
GRANT ALL ON TABLE "public"."rollover_runs" TO "service_role";



GRANT ALL ON SEQUENCE "public"."rollover_runs_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."rollover_runs_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."rollover_runs_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."school_calendar_dates" TO "anon";
GRANT ALL ON TABLE "public"."school_calendar_dates" TO "authenticated";
GRANT ALL ON TABLE "public"."school_calendar_dates" TO "service_role";



GRANT ALL ON SEQUENCE "public"."school_calendar_dates_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."school_calendar_dates_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."school_calendar_dates_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."school_head_assignments" TO "anon";
GRANT ALL ON TABLE "public"."school_head_assignments" TO "authenticated";
GRANT ALL ON TABLE "public"."school_head_assignments" TO "service_role";



GRANT ALL ON SEQUENCE "public"."school_head_assignments_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."school_head_assignments_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."school_head_assignments_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."school_profiles" TO "anon";
GRANT ALL ON TABLE "public"."school_profiles" TO "authenticated";
GRANT ALL ON TABLE "public"."school_profiles" TO "service_role";



GRANT ALL ON SEQUENCE "public"."school_profiles_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."school_profiles_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."school_profiles_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."school_record_events" TO "anon";
GRANT ALL ON TABLE "public"."school_record_events" TO "authenticated";
GRANT ALL ON TABLE "public"."school_record_events" TO "service_role";



GRANT ALL ON SEQUENCE "public"."school_record_events_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."school_record_events_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."school_record_events_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."school_record_requests" TO "anon";
GRANT ALL ON TABLE "public"."school_record_requests" TO "authenticated";
GRANT ALL ON TABLE "public"."school_record_requests" TO "service_role";



GRANT ALL ON SEQUENCE "public"."school_record_requests_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."school_record_requests_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."school_record_requests_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."school_years" TO "anon";
GRANT ALL ON TABLE "public"."school_years" TO "authenticated";
GRANT ALL ON TABLE "public"."school_years" TO "service_role";



GRANT ALL ON SEQUENCE "public"."school_years_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."school_years_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."school_years_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."section_transfer_requests" TO "anon";
GRANT ALL ON TABLE "public"."section_transfer_requests" TO "authenticated";
GRANT ALL ON TABLE "public"."section_transfer_requests" TO "service_role";



GRANT ALL ON SEQUENCE "public"."section_transfer_requests_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."section_transfer_requests_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."section_transfer_requests_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."sections" TO "anon";
GRANT ALL ON TABLE "public"."sections" TO "authenticated";
GRANT ALL ON TABLE "public"."sections" TO "service_role";



GRANT ALL ON SEQUENCE "public"."sections_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."sections_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."sections_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."security_incident_events" TO "anon";
GRANT ALL ON TABLE "public"."security_incident_events" TO "authenticated";
GRANT ALL ON TABLE "public"."security_incident_events" TO "service_role";



GRANT ALL ON SEQUENCE "public"."security_incident_events_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."security_incident_events_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."security_incident_events_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."security_incidents" TO "anon";
GRANT ALL ON TABLE "public"."security_incidents" TO "authenticated";
GRANT ALL ON TABLE "public"."security_incidents" TO "service_role";



GRANT ALL ON SEQUENCE "public"."security_incidents_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."security_incidents_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."security_incidents_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."security_policies" TO "anon";
GRANT ALL ON TABLE "public"."security_policies" TO "authenticated";
GRANT ALL ON TABLE "public"."security_policies" TO "service_role";



GRANT ALL ON SEQUENCE "public"."security_policies_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."security_policies_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."security_policies_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."sessions" TO "anon";
GRANT ALL ON TABLE "public"."sessions" TO "authenticated";
GRANT ALL ON TABLE "public"."sessions" TO "service_role";



GRANT ALL ON TABLE "public"."student_academic_records" TO "anon";
GRANT ALL ON TABLE "public"."student_academic_records" TO "authenticated";
GRANT ALL ON TABLE "public"."student_academic_records" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_academic_records_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_academic_records_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_academic_records_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."student_assessment_items" TO "anon";
GRANT ALL ON TABLE "public"."student_assessment_items" TO "authenticated";
GRANT ALL ON TABLE "public"."student_assessment_items" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_assessment_items_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_assessment_items_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_assessment_items_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."student_assessments" TO "anon";
GRANT ALL ON TABLE "public"."student_assessments" TO "authenticated";
GRANT ALL ON TABLE "public"."student_assessments" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_assessments_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_assessments_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_assessments_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."student_clearances" TO "anon";
GRANT ALL ON TABLE "public"."student_clearances" TO "authenticated";
GRANT ALL ON TABLE "public"."student_clearances" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_clearances_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_clearances_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_clearances_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."student_payment_allocations" TO "anon";
GRANT ALL ON TABLE "public"."student_payment_allocations" TO "authenticated";
GRANT ALL ON TABLE "public"."student_payment_allocations" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_payment_allocations_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_payment_allocations_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_payment_allocations_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."student_payments" TO "anon";
GRANT ALL ON TABLE "public"."student_payments" TO "authenticated";
GRANT ALL ON TABLE "public"."student_payments" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_payments_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_payments_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_payments_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."student_report_cards" TO "anon";
GRANT ALL ON TABLE "public"."student_report_cards" TO "authenticated";
GRANT ALL ON TABLE "public"."student_report_cards" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_report_cards_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_report_cards_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_report_cards_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."student_withdrawals" TO "anon";
GRANT ALL ON TABLE "public"."student_withdrawals" TO "authenticated";
GRANT ALL ON TABLE "public"."student_withdrawals" TO "service_role";



GRANT ALL ON SEQUENCE "public"."student_withdrawals_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."student_withdrawals_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."student_withdrawals_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."students" TO "anon";
GRANT ALL ON TABLE "public"."students" TO "authenticated";
GRANT ALL ON TABLE "public"."students" TO "service_role";



GRANT ALL ON SEQUENCE "public"."students_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."students_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."students_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."system_backups" TO "anon";
GRANT ALL ON TABLE "public"."system_backups" TO "authenticated";
GRANT ALL ON TABLE "public"."system_backups" TO "service_role";



GRANT ALL ON SEQUENCE "public"."system_backups_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."system_backups_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."system_backups_id_seq" TO "service_role";



GRANT ALL ON TABLE "public"."users" TO "anon";
GRANT ALL ON TABLE "public"."users" TO "authenticated";
GRANT ALL ON TABLE "public"."users" TO "service_role";



GRANT ALL ON SEQUENCE "public"."users_id_seq" TO "anon";
GRANT ALL ON SEQUENCE "public"."users_id_seq" TO "authenticated";
GRANT ALL ON SEQUENCE "public"."users_id_seq" TO "service_role";









ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON SEQUENCES TO "postgres";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON SEQUENCES TO "anon";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON SEQUENCES TO "authenticated";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON SEQUENCES TO "service_role";






ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON FUNCTIONS TO "postgres";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON FUNCTIONS TO "anon";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON FUNCTIONS TO "authenticated";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON FUNCTIONS TO "service_role";






ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON TABLES TO "postgres";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON TABLES TO "anon";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON TABLES TO "authenticated";
ALTER DEFAULT PRIVILEGES FOR ROLE "postgres" IN SCHEMA "public" GRANT ALL ON TABLES TO "service_role";































