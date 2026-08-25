SET session_replication_role = replica;

--
-- PostgreSQL database dump
--

-- \restrict pGWPdbTH1k9nTLRUtRuZviCrlGW8qYiWFE11zBaHM0SW4bCdTeFMdaDAcW6AZts

-- Dumped from database version 17.6
-- Dumped by pg_dump version 17.6

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Data for Name: audit_log_entries; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."audit_log_entries" ("instance_id", "id", "payload", "created_at", "ip_address") FROM stdin;
\.


--
-- Data for Name: custom_oauth_providers; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."custom_oauth_providers" ("id", "provider_type", "identifier", "name", "client_id", "client_secret", "acceptable_client_ids", "scopes", "pkce_enabled", "attribute_mapping", "authorization_params", "enabled", "email_optional", "issuer", "discovery_url", "skip_nonce_check", "cached_discovery", "discovery_cached_at", "authorization_url", "token_url", "userinfo_url", "jwks_uri", "created_at", "updated_at", "custom_claims_allowlist") FROM stdin;
\.


--
-- Data for Name: flow_state; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."flow_state" ("id", "user_id", "auth_code", "code_challenge_method", "code_challenge", "provider_type", "provider_access_token", "provider_refresh_token", "created_at", "updated_at", "authentication_method", "auth_code_issued_at", "invite_token", "referrer", "oauth_client_state_id", "linking_target_id", "email_optional") FROM stdin;
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."users" ("instance_id", "id", "aud", "role", "email", "encrypted_password", "email_confirmed_at", "invited_at", "confirmation_token", "confirmation_sent_at", "recovery_token", "recovery_sent_at", "email_change_token_new", "email_change", "email_change_sent_at", "last_sign_in_at", "raw_app_meta_data", "raw_user_meta_data", "is_super_admin", "created_at", "updated_at", "phone", "phone_confirmed_at", "phone_change", "phone_change_token", "phone_change_sent_at", "email_change_token_current", "email_change_confirm_status", "banned_until", "reauthentication_token", "reauthentication_sent_at", "is_sso_user", "deleted_at", "is_anonymous") FROM stdin;
\.


--
-- Data for Name: identities; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."identities" ("provider_id", "user_id", "identity_data", "provider", "last_sign_in_at", "created_at", "updated_at", "id") FROM stdin;
\.


--
-- Data for Name: instances; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."instances" ("id", "uuid", "raw_base_config", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: oauth_clients; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."oauth_clients" ("id", "client_secret_hash", "registration_type", "redirect_uris", "grant_types", "client_name", "client_uri", "logo_uri", "created_at", "updated_at", "deleted_at", "client_type", "token_endpoint_auth_method") FROM stdin;
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."sessions" ("id", "user_id", "created_at", "updated_at", "factor_id", "aal", "not_after", "refreshed_at", "user_agent", "ip", "tag", "oauth_client_id", "refresh_token_hmac_key", "refresh_token_counter", "scopes") FROM stdin;
\.


--
-- Data for Name: mfa_amr_claims; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."mfa_amr_claims" ("session_id", "created_at", "updated_at", "authentication_method", "id") FROM stdin;
\.


--
-- Data for Name: mfa_factors; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."mfa_factors" ("id", "user_id", "friendly_name", "factor_type", "status", "created_at", "updated_at", "secret", "phone", "last_challenged_at", "web_authn_credential", "web_authn_aaguid", "last_webauthn_challenge_data") FROM stdin;
\.


--
-- Data for Name: mfa_challenges; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."mfa_challenges" ("id", "factor_id", "created_at", "verified_at", "ip_address", "otp_code", "web_authn_session_data") FROM stdin;
\.


--
-- Data for Name: oauth_authorizations; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."oauth_authorizations" ("id", "authorization_id", "client_id", "user_id", "redirect_uri", "scope", "state", "resource", "code_challenge", "code_challenge_method", "response_type", "status", "authorization_code", "created_at", "expires_at", "approved_at", "nonce") FROM stdin;
\.


--
-- Data for Name: oauth_client_states; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."oauth_client_states" ("id", "provider_type", "code_verifier", "created_at") FROM stdin;
\.


--
-- Data for Name: oauth_consents; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."oauth_consents" ("id", "user_id", "client_id", "scopes", "granted_at", "revoked_at") FROM stdin;
\.


--
-- Data for Name: one_time_tokens; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."one_time_tokens" ("id", "user_id", "token_type", "token_hash", "relates_to", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: refresh_tokens; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."refresh_tokens" ("instance_id", "id", "token", "user_id", "revoked", "created_at", "updated_at", "parent", "session_id") FROM stdin;
\.


--
-- Data for Name: sso_providers; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."sso_providers" ("id", "resource_id", "created_at", "updated_at", "disabled") FROM stdin;
\.


--
-- Data for Name: saml_providers; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."saml_providers" ("id", "sso_provider_id", "entity_id", "metadata_xml", "metadata_url", "attribute_mapping", "created_at", "updated_at", "name_id_format") FROM stdin;
\.


--
-- Data for Name: saml_relay_states; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."saml_relay_states" ("id", "sso_provider_id", "request_id", "for_email", "redirect_to", "created_at", "updated_at", "flow_state_id") FROM stdin;
\.


--
-- Data for Name: sso_domains; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."sso_domains" ("id", "sso_provider_id", "domain", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: webauthn_challenges; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."webauthn_challenges" ("id", "user_id", "challenge_type", "session_data", "created_at", "expires_at") FROM stdin;
\.


--
-- Data for Name: webauthn_credentials; Type: TABLE DATA; Schema: auth; Owner: supabase_auth_admin
--

COPY "auth"."webauthn_credentials" ("id", "user_id", "credential_id", "public_key", "attestation_type", "aaguid", "sign_count", "transports", "backup_eligible", "backed_up", "friendly_name", "created_at", "updated_at", "last_used_at") FROM stdin;
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."users" ("id", "name", "email", "email_verified_at", "password", "remember_token", "created_at", "updated_at", "role", "department", "status", "last_login_at", "staff_title", "must_change_password", "password_changed_at", "teaching_grade_levels", "failed_login_attempts", "last_failed_login_at", "two_factor_secret", "two_factor_confirmed_at", "two_factor_recovery_codes") FROM stdin;
10	Nora Cruz	library@mmsc.edu.ph	2026-08-10 15:17:29	$2y$12$IJfvDR.p.ynbkAqncpGDqe37gE9ljwj8iNX4yT752TQTqvVDzO4g2	QK7AqbiJQlMsZDbJTZsr3mTsHZgq1oItkNs924o4yPwr8eCM40G5JzXX4HxL	2026-08-06 08:32:50	2026-08-23 11:47:17	library	Library	Active	2026-08-23 11:47:17	Librarian	f	\N	\N	0	2026-08-22 12:59:53	\N	\N	\N
7	Carlos Mendoza	accounting@mmsc.edu.ph	2026-08-10 15:17:28	$2y$12$BzuSaYMQhObDE7ylk5JukePTofVTXyqAuNQ6ejAey6WEyAZaapfF.	65H3bibj2yM493hdyqM3IAchBsgj7q2qjs1fiM796QcUmXPKIHEYsBEJ0Kn2	2026-08-06 08:32:50	2026-08-24 16:53:52	accounting	Cashier	Active	2026-08-24 16:53:52	Cashier	f	\N	\N	0	\N	\N	\N	\N
9	Ben Aquino	guidance@mmsc.edu.ph	2026-08-10 15:17:29	$2y$12$CNRKGTby6/.ujfd8j2V0geI0RGOJWcqNz887EBVdrSkr1SECqMMB6	2ltujYqou5JTa9Dkp3u5mBJUu1hodKD1Vp11eaIRi9tQ04aMzkZIpAi9mPqc	2026-08-06 08:32:50	2026-08-24 16:48:23	guidance	Guidance Office	Active	2026-08-24 16:48:23	Guidance	f	\N	\N	0	2026-08-24 16:22:07	\N	\N	\N
29	Shaira Mae Redona	redonashairamae@mmsc.edu.ph	\N	$2y$12$cRs86deLrTcozOnYe0q6L.sBvWhfD0fESQP53ouQiNkaSiCiEJV4m	\N	2026-08-17 06:02:13	2026-08-17 06:02:13	student	\N	Active	\N	\N	t	\N	\N	0	\N	\N	\N	\N
11	Lorna Villanueva	principal@mmsc.edu.ph	2026-08-10 15:17:30	$2y$12$kZ5kwX9pzw5f4ZIzbJt7cOMRZqqkIq3SrUdy7Ys/aQO8ozJiABOZy	f0krdWAlqIhKPqCTBwFEheprTzJIT0Xv8RzMCBEQaFCDsmRl0LIMRfOtAtpw	2026-08-06 08:45:54	2026-08-24 16:49:10	school_head	Basic Education Office	Active	2026-08-24 16:49:10	Principal	f	\N	\N	0	\N	\N	\N	\N
12	Mark Anthony Sy	msy@mmsc.edu.ph	2026-08-10 15:17:31	$2y$12$A/f.O.ZqxDfPfZKjth7Cu.8FH8cRsopXj6BT9IRZCoKMqUyZKYyBi	\N	2026-08-06 08:45:54	2026-08-10 15:17:31	\N	Grade 5 - Mabini	Active	\N	Teacher	f	\N	\N	0	\N	\N	\N	\N
13	Jenny Alcantara	jalcantara@mmsc.edu.ph	2026-08-10 15:17:31	$2y$12$ZSQWeQU7Fo3qVddd4HMnT.cnEJ8m1G0s.3sHl34DUeDsH6taXTGai	\N	2026-08-06 08:45:55	2026-08-22 06:32:45	\N	Grade 9 - Rizal	Suspended	\N	Teacher	f	\N	\N	0	\N	\N	\N	\N
14	Ernesto Lim	elim@mmsc.edu.ph	2026-08-10 15:17:32	$2y$12$HpHLvFUik9EA0M3gju/ituK69Lqkwtemf9K6BTAclfljD9dlyl3mO	\N	2026-08-06 08:45:56	2026-08-10 15:17:32	\N	Property & Facilities	Active	\N	Property Custodian	f	\N	\N	0	\N	\N	\N	\N
2	Maria Dela Cruz	parent@gmail.com	2026-08-10 15:17:25	$2y$12$O72TBVBSwe0.N9y7Pfob8OC1MPT/xCdef/AQkS1lfTwpxe3raWCmO	xBoez8BLDkaRXunwXnFZrTZejyE1ysDADoVlErfmiXW6BCxRkYF3iItp55CA	2026-08-06 08:32:49	2026-08-23 06:20:07	parent	\N	Active	2026-08-23 06:20:07	Parent	f	\N	\N	0	\N	\N	\N	\N
4	Ramon Santos	admin@mmsc.edu.ph	2026-08-10 15:17:26	$2y$12$MewMnfOUw2d6dfwWjUMSNOrHxCqmBeM.XXdVQiwhm0.6ALGHpvtIS	Rb8vHxnUbUxzHkoa7svFoud0Vw8w4CRgCdYBFxV7P3eOL3ZyS1IK82Gt6egr	2026-08-06 08:32:50	2026-08-24 16:51:53	admin	School Director	Active	2026-08-24 16:51:53	Admin	f	\N	\N	0	2026-08-24 02:12:14	\N	\N	\N
26	Mia jhoy Pabia	mia.jhoy.pabia@student.mmsc.edu.ph	\N	$2y$12$zKJkYaB2SuOVk8U5R2LEzeay4jV0AChnhHFbhgUu/pEu9LQGTy3qG	\N	2026-08-15 01:39:32	2026-08-15 01:39:32	student	\N	Active	\N	\N	t	\N	\N	0	\N	\N	\N	\N
18	Jeneva ybanez	jeneva.ybanez@student.mmsc.edu.ph	\N	$2y$12$ajdEML9402ABUMQ1aArkg.IwYLCcaEwWP5rnAVOkJaUejZzJSVeGa	\N	2026-08-12 23:27:20	2026-08-12 23:27:20	student	\N	Pending Activation	\N	\N	f	\N	\N	0	\N	\N	\N	\N
22	Jerwin azores orquiola	jerwin.orquiola@student.mmsc.edu.ph	\N	$2y$12$FYh60xJmGCYN6aFLJfUJfu.AS4KCU/JhpwESnVe43UYoAnVPHMNES	\N	2026-08-13 01:58:43	2026-08-13 01:58:43	student	\N	Pending Activation	\N	\N	f	\N	\N	0	\N	\N	\N	\N
23	Jellina Athena Cabural Murillo	jellina.athena.murillo@student.mmsc.edu.ph	\N	$2y$12$5FhaioFUQ9xZWH4sg.BiTOfS0k8zuhOMK/xd9BE.GughAwBgQV3OG	\N	2026-08-14 14:41:51	2026-08-14 14:41:51	student	\N	Pending Activation	\N	\N	f	\N	\N	0	\N	\N	\N	\N
27	Mia joy Pabia	pabiamiajoy@mmsc.edu.ph	\N	$2y$12$XKZ7yLE1BcbLI6b8DUMF4uL0SpAPCnU0gQ15DeC.msVZf46ZWQWlC	yR1ZpYVPZDkuCeONS7qkNB4ZX3VESgmQpzSZjeBEbdGZOf5q8p3RFJW0pkM6	2026-08-15 02:13:15	2026-08-15 02:23:18	student	\N	Active	2026-08-15 02:21:58	\N	f	2026-08-15 02:23:18	\N	0	\N	\N	\N	\N
8	Liza Torres	canteen@mmsc.edu.ph	2026-08-10 15:17:28	$2y$12$WxU.G5QXcxQPE5/eed18nuzY4KjurmPQ4hWtaBWyRqoF7J6KhklAC	Rl365qewxMCKRXcSfmck1EiFaC6aZgnMEAHfGYfk95oEFqg8UGboWMJSOJgs	2026-08-06 08:32:50	2026-08-23 10:40:36	canteen	Canteen	Active	2026-08-23 10:40:36	Canteen	f	\N	\N	0	\N	\N	\N	\N
6	Grace Lim	adviser@mmsc.edu.ph	2026-08-10 15:17:27	$2y$12$Mjg6lRI2BQexS59bpXAc6OdQZVI2LNASDnS8k2Wwdw0BCFXbPyewe	oLK1vJH57CtuMg4Fn68W9dloPANu23iQf4Onq2Gw1RUWNjMWsWXxo4fxIgbM	2026-08-06 08:32:50	2026-08-24 16:32:20	adviser	Grade 10 - Faith	Active	2026-08-24 16:32:20	Teacher	f	\N	\N	0	\N	\N	\N	\N
5	Sys Admin	superadmin@mmsc.edu.ph	2026-08-10 15:17:27	$2y$12$jts8LwKUymgwbBYat7h6Reqk5BoN4XGc7VO0hXdptwttmSTjeMPOS	Z5fFo3EK1Zq3ThyFv7MkU5dqrPD09fTHSGJU3fN13OhH53tGdsTUNYrE1iwN	2026-08-06 08:32:50	2026-08-24 14:57:46	super_admin	IT/Infra	Active	2026-08-24 14:57:46	Super Admin	f	\N	\N	0	\N	eyJpdiI6IlVPaGhRTitwS0Vob0htRU1jVG11UFE9PSIsInZhbHVlIjoiSmNkZ3ZZL0xsNFVsM25aejZLWEVNR1BwaHBOUzVJWnhWakxVY2ttZTFsdEJHYUV2bVdlRVR1ZitHTVZNY0J2TCIsIm1hYyI6IjRlNWVhMGQwNDU5NTEyNWM3MGFjYjBkM2I4YzczYThlMzU4NGEwYWZmYmFhZTMyYjY0MWYyZTgyYjdkZGUyNzQiLCJ0YWciOiIifQ==	\N	\N
3	Ana Reyes	registrar@mmsc.edu.ph	2026-08-10 15:17:25	$2y$12$OaXfpKDcP3LkqMDt9t2SIukhQ6pPeNH7M1Ygki3SHeGQARkWW8FVS	T613kO0yco7S8UtHZaOoh5rZc6CguYSFBed7nazB1xrq7KZtkDlmBBmH1i85	2026-08-06 08:32:49	2026-08-23 11:44:33	registrar	Registrar's Office	Active	2026-08-23 11:44:33	Registrar	f	\N	\N	0	2026-08-23 11:08:04	\N	\N	\N
1	Juan Dela Cruz	student@mmsc.edu.ph	2026-08-10 15:17:23	$2y$12$YqbitjrdysmVfaaqT6zKF.GxbrVTKo5MM3mzs5AZEKPutcXzut.eS	E3zLExeZ0XeNauJOowfp0N5eYC6Nl0sH9MyoXCPFvmqQcHxn0oi9CvEiQ3I2	2026-08-06 08:32:49	2026-08-23 12:10:00	student	\N	Active	2026-08-23 12:10:00	Student	f	\N	\N	0	\N	eyJpdiI6Im1wZ0QwVjMxMkc1Z3I5aVpGbmRCMlE9PSIsInZhbHVlIjoiZldsRDlzdkdMejZPMEt6QWhPNWNrdEp4dUZUY0tYdG03Mzd2Y1VscGhxSmNQZlhTU2xyQS9Ec2RxUVdKQkE2ayIsIm1hYyI6IjlmMTc4Yzc0MjFlZTc1ZDAwY2U0ZjJjODVkMzNmNDU2NWU0NjFlZmY3YzcyYWY3NWU5YzJhNjk0MjAzNzZlMDEiLCJ0YWciOiIifQ==	2026-08-23 06:02:21	eyJpdiI6IlJqelMxOHB3TVMvQVlTcGhJb1dUQWc9PSIsInZhbHVlIjoiK3ZaZmZmV3l2Z1dYRUJVeUhnYzlyNnFxWVpDZnNYQlI4K1BhUXhZREx5b1dEa2lrdHh6SVh5YWRrdk1aNkNIT0YxcGt4QWNQRG12YTZLdmM4b1FVUzZocUxtajVndUI1VFJCMnJndmw2QTN0WksxL2ltVlFPR1BpWWFJM2JWdDBHYXNKR0ZCb0NLcWZkZmhrNFA5QmxRa0lsY3lNaXhDNStWODFmZUExTlNrPSIsIm1hYyI6ImM2ZjE5NDBmZWQ5ODQxMWJiMGQ3ODQyZmQxMWNlZjQyODQ3NTFlN2IwMTQxODkyZjZhY2NhNTEzZjU0NDM1NzgiLCJ0YWciOiIifQ==
36	Jenny Joy Azores Orquiola	orquiolajennyjoya@mmsc.edu.ph	\N	$2y$12$PJ96zNrkoV3jvKFK0kyQTeDSgMpj95uo/6cryyIHsUHH4XbnJOzf2	vYF7C4Se3MArULXihshJhSKm6tlSf1pSArKtmy5l9yNkvLFkWN83u8unxqWq	2026-08-23 13:36:56	2026-08-23 14:04:05	student	\N	Active	2026-08-23 13:41:45	\N	f	2026-08-23 14:04:05	\N	0	\N	\N	\N	\N
30	Jenny Ny Orquiola	orquiolajennyjoy@gmail.com	\N	$2y$12$/Hepg1u56X2zXvYci8yMjOQmPCgyZnptaLUUqW.O44FrMcvAOzoDe	inKXy9UzZf6VhjWyxMHZh8XplC8jpo9ZNlyxCKy4tBqex6kNVUOMar6nyqsD	2026-08-22 06:37:41	2026-08-24 14:59:26	registrar	Office of the President	Active	2026-08-24 14:59:26	Lead Registrar	f	2026-08-22 06:50:15	\N	0	2026-08-24 14:57:11	eyJpdiI6Iitjd0M2Q1BPZ3BIcUpsN3FzM1A3ZVE9PSIsInZhbHVlIjoiM0JWT0dxZWhOUlBKVWVqd2Z3RnFqMTZLWFluQmhEVEF1NHFVcWdDV2lCZWpoRzNnTGxyb2RZSTk0TzA2VFZXcCIsIm1hYyI6ImMzZTdkMTIwNzZjNzdjZWRlODQzMGYyOGEwNWY0MWY1OGRmOGE0Yzk2ZGUzOTdjMDA4ZDk5NjIxN2I5YTk1YTciLCJ0YWciOiIifQ==	2026-08-23 04:03:02	eyJpdiI6Ikc2NlhpN0JwYVFOM2pVeVRvSU8zWlE9PSIsInZhbHVlIjoiS1FVZU5QcVgzc3ZYSThnN0xSMUoyU21ZR0VnL1ZnWkV0NG1JUTN4Z1VBMmNja1dWWjg4eEhBZlFVeFg4VmdVV1E2aFhpRUJyNWs5QjVzT1J2VzZ2UEQydU8vOVdKSGNRc0ZRRCtVYVlSb1FuVzBJbWJFRm1MSjRCL3ZFZWF0Wk5JUFlYMjJubVVGYVJVcTlEajM1S2lsbVBKME9qb3AwZDBQazJnczNvZDhvPSIsIm1hYyI6IjAzMWJjYWU4OTY5Zjg1OTI3MmJjMDQ0YjYxMGZjNmNkMjAwZjBkNzhmM2IxN2QwZDJjNGQ3NTBiNTBmNjcwOTciLCJ0YWciOiIifQ==
\.


--
-- Data for Name: access_requests; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."access_requests" ("id", "type", "subject_user_id", "subject_name", "detail", "requested_by", "status", "resolved_by_id", "resolved_at", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: admission_applications; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."admission_applications" ("id", "google_id", "google_email", "google_name", "google_avatar", "reference_code", "status", "current_step", "academic_year", "filler_type", "grade_level", "shs_track", "shs_strand", "applicant_type", "prev_school_name", "prev_school_type", "last_grade_completed", "school_year_completed", "lrn", "transfer_reason", "voucher_status", "voucher_type", "first_name", "middle_name", "no_middle_name", "last_name", "suffix", "date_of_birth", "gender", "place_of_birth", "nationality", "religion", "mother_tongue", "address_street", "address_barangay", "address_city", "address_province", "address_zip", "telephone_no", "has_sibling", "siblings", "father_name", "father_occupation", "father_mobile", "mother_name", "mother_occupation", "mother_mobile", "guardian_name", "guardian_relation", "guardian_email", "guardian_mobile", "consent_at", "submitted_at", "created_at", "updated_at", "review_status", "resubmission", "onsite_scheduled_at", "onsite_verified_at", "enrolled_at", "rejected_at", "rejection_reason", "registrar_remarks", "expires_at", "last_reminder_day", "reviewed_by", "reviewed_at", "student_user_id", "parent_user_id", "student_portal_opt_in", "is_walk_in", "walked_in_by", "walked_in_at", "ip_ethnic_group") FROM stdin;
34	walkin-26b91dfc-e047-454e-8a3f-cbd0d6da790e	walkin+98506fae-f343-43ff-8757-46881af1ab20@mmsc.local	\N	\N	MMSC-2026-00004	submitted	3	2026-2027	\N	jhs	\N	\N	transferee	Dasma North	Public	Grade 8	SY 2023–2024	107922100774	Academic Program	no	\N	Shaira Mae	\N	t	Redona	\N	2002-07-27	Female	cavite	Filipino	Christian	Filipino	Area F	San Mateo	Dasmarinas	Cavite	41114	\N	f	\N	Shiara father	n/a	09473829288	Shiara father	n/a	09473829288	Shiara father	Father	jjaorquiola@kld.edu.ph	09473829288	2026-08-17 02:37:13	2026-08-17 02:37:13	2026-08-17 02:29:19	2026-08-17 06:02:13	officially_enrolled	f	\N	2026-08-17 02:37:13	2026-08-17 06:02:13	\N	\N	\N	\N	\N	3	2026-08-17 06:02:13	29	\N	\N	t	3	2026-08-17 02:29:19	\N
19	102951604756701148836	orquiola.jennyjoy.kld@gmail.com	Jenny joy Orquiola	https://lh3.googleusercontent.com/a/ACg8ocIpwZ1GxczCQ4A2QTWzsN8rqUVEhkVC5mHqCTyKQCwnQ_LfC88=s96-c	MMSC-2026-00002	submitted	3	2026-2027	student	jhs	\N	\N	new	DIHS	Public	\N	SY 2024–2025	107922100774	\N	yes	PEAC ESC Grantee	Jeneva	\N	t	ybanez	\N	2019-07-13	Female	Dasmarinas	Filipino	Roman Catholic	Tagalog	123 mabini	San mateo	Dasmarinas	Cavite	4114	\N	f	\N	Jeneva Father	n/a	09473829288	Jeneva Mother	n/a	09473829288	Jeneva Mother	Mother	orquiola.jennyjoy.kld@gmail.com	09473829288	2026-08-12 23:17:55	2026-08-12 23:17:55	2026-08-12 23:13:52	2026-08-12 23:27:20	officially_enrolled	f	2026-08-22 07:21:00	2026-08-12 23:22:32	2026-08-12 23:27:20	\N	\N	\N	\N	\N	3	2026-08-12 23:27:20	18	\N	\N	f	\N	\N	\N
46	118041104285918881027	jjaorquiola@kld.edu.ph	JENNY JOY AZORES ORQUIOLA	https://lh3.googleusercontent.com/a/ACg8ocKMhjj9yMY3l7mk6VZNys_yWkvbQdxBjgT6Itii8QmisqFvLag=s96-c	MMSC-2026-00007	submitted	3	2026-2027	parent	elem	\N	\N	new	Dasma day care	Public	\N	SY 2020–2021	\N	\N	no	\N	Chloe Julia	\N	t	Fornal	\N	2010-07-24	Female	Dasma Cavite	Filipino	Roman Catholic	Tagalog	San Fernando	San Cristo	Dasmarinas	Cavite	4114	\N	f	\N	Chloe fatherly	n/a	09473829288	Chloe Motherly	n/a	09473829288	Chloe Motherly	Mother	jjaorquiola@kld.edu.ph	09473829288	2026-08-24 15:28:17	2026-08-24 15:28:17	2026-08-24 15:24:08	2026-08-24 15:29:20	approved_awaiting_onsite	f	2026-08-31 07:00:00	\N	\N	\N	\N	Please arrive within the scheduled day's operating hours (7:00 AM–5:00 PM) at the Office of the Registrar. Bring the original copies of every document you uploaded, plus your printed Application Form.	2026-10-23 15:28:17	\N	30	2026-08-24 15:29:20	\N	\N	\N	f	\N	\N	\N
43	walkin-f22c1994-4322-44b9-84cb-df9077e03fd7	walkin+bc4af2c1-2f69-4c61-a594-3a6a49310dae@mmsc.local	\N	\N	MMSC-2026-00005	submitted	3	2026-2027	\N	elem	\N	\N	new	Day care dasma	Public	\N	SY 2024–2025	\N	\N	no	\N	Hans	\N	t	Gayon	\N	2022-07-08	Male	cavite	Filipino	catholic	tagalog	blk 1 lot 9	sto tomas	Dasmarinas	Cavite	4114	\N	f	\N	hans parents	\N	947382928	hans parents	\N	09473829288	hans parents	Father	orquiolajennyjoy@gmail.com	09473829288	2026-08-19 07:20:24	2026-08-19 07:20:24	2026-08-19 07:17:44	2026-08-24 16:46:14	payment_cleared	f	\N	2026-08-19 07:20:24	\N	\N	\N	\N	2026-10-18 07:20:24	\N	3	2026-08-19 07:20:24	\N	\N	\N	t	3	2026-08-19 07:17:44	\N
27	walkin-e259ca91-d878-40df-894e-de31a1d93aae	walkin+ffc32575-8a47-4f23-bca2-81f5c3c451ff@mmsc.local	\N	\N	\N	draft	0	2026-2027	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	no	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-14 14:23:42	2026-08-14 14:23:42	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	t	3	2026-08-14 14:23:42	\N
32	walkin-0e77bc44-2fb7-45e7-a0f8-4633e0427ccb	walkin+f1d0c0d1-be12-478d-8b1f-22003a45c30a@mmsc.local	\N	\N	\N	draft	0	2026-2027	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	no	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-17 02:26:29	2026-08-17 02:26:29	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	t	3	2026-08-17 02:26:29	\N
36	walkin-490475cb-b9da-484b-9ddf-7db614e0ed3a	walkin+38af2dd2-0098-480f-ad32-487ff6055c36@mmsc.local	\N	\N	\N	draft	0	2026-2027	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	no	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-19 07:05:26	2026-08-19 07:05:26	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	t	3	2026-08-19 07:05:25	\N
37	walkin-e590020d-affe-4c07-82d8-d79ef9089f4a	walkin+e1dd6562-7401-4210-802d-6f58db548b65@mmsc.local	\N	\N	\N	draft	0	2026-2027	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	no	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-19 07:05:27	2026-08-19 07:05:27	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	t	3	2026-08-19 07:05:27	\N
38	walkin-b40a2097-e340-4d4e-8b5e-475fc8f3312e	walkin+f3092c07-ec4e-489f-91df-509b87624a46@mmsc.local	\N	\N	\N	draft	0	2026-2027	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	no	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-19 07:05:30	2026-08-19 07:05:30	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	t	3	2026-08-19 07:05:30	\N
45	115421438230474902502	orquiolajennyjoy@gmail.com	Jenny joy Orquiola	https://lh3.googleusercontent.com/a/ACg8ocLjwYZSQxkhvNy2Ui-heMqVnsVI6NUVMuf0m2Ldq4R3kF0_osLG=s96-c	MMSC-2026-00006	submitted	3	2026-2027	student	shs	academic	stem	new	DIHS	Public	\N	SY 2023–2024	107922100774	\N	yes	Public JHS Graduate	Jenny Joy	Azores	f	Orquiola	\N	2005-07-23	Female	Dasmarinas Cavite	Filipino	Roman Catholic	Tagalog	blk 12 lot 25	Brgy. San dionision	Dasmarinas	Cavite	4114	\N	f	\N	Conrado Orquiola	n/a	09473829288	Ruby Azores	n/a	09473829288	Conrado Orquiola	Father	orquiolajennyjoy@gmail.com	09473829288	2026-08-23 13:22:20	2026-08-23 13:22:20	2026-08-23 13:17:46	2026-08-23 13:36:57	officially_enrolled	f	2026-08-31 07:00:00	2026-08-23 13:31:00	2026-08-23 13:36:57	\N	\N	Please arrive within the scheduled day's operating hours (7:00 AM–5:00 PM) at the Office of the Registrar. Bring the original copies of every document you uploaded, plus your printed Application Form.	\N	\N	30	2026-08-23 13:36:57	36	30	\N	f	\N	\N	\N
\.


--
-- Data for Name: sections; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."sections" ("id", "academic_year", "grade_level", "strand", "name", "adviser_id", "capacity", "is_finalized", "finalized_at", "created_at", "updated_at", "finalized_by", "min_students") FROM stdin;
13	2026-2027	Grade 11	STEM	A	6	30	t	2026-08-20 15:32:47	2026-08-20 00:52:10	2026-08-20 15:32:47	3	\N
15	2026-2027	Grade 7	\N	Zinnia	6	30	t	2026-08-20 15:32:47	2026-08-20 14:43:08	2026-08-20 15:32:47	3	\N
\.


--
-- Data for Name: students; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."students" ("id", "admission_application_id", "student_no", "lrn", "first_name", "middle_name", "last_name", "suffix", "date_of_birth", "gender", "academic_year", "grade_level", "strand", "section_id", "enrollment_status", "guardian_name", "guardian_relation", "guardian_mobile", "guardian_email", "address_street", "address_barangay", "address_city", "address_province", "address_zip", "user_id", "parent_user_id", "created_at", "updated_at", "officially_enrolled_at", "officialized_by", "student_status", "enrollment_type", "eosy_status", "eosy_recorded_by", "eosy_recorded_at", "post_school_status", "sf10_status", "sf10_note", "place_of_birth", "nationality", "religion", "mother_tongue", "father_name", "father_occupation", "father_mobile", "mother_name", "mother_occupation", "mother_mobile", "parent_portal_opt_in", "ip_ethnic_group", "track", "shs_course", "term", "source") FROM stdin;
10	\N	2026-00004	107922100774	Jellina Athena	Cabural	Murillo	\N	2011-07-14	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	Jellis Mother	Mother	09473829288	orquiolajennyjoy@gmail.com	Blk 13	daming kalye st.	Dasmarinas	Cavite	4114	1	2	2026-08-14 14:41:50	2026-08-20 00:52:21	\N	\N	active	new	\N	\N	\N	\N	on_file	\N	Cavite	Filipino	Catholic	Tagalog	Jellis Father	n/a	09473829288	Jellis Mother	n/a	09473829288	\N	\N	\N	\N	\N	import
17	\N	2026-00010	132526291403	Ryan Aquino	\N	Flores	\N	2013-12-31	Male	2026-2027	Grade 11	STEM	13	temporarily_enrolled	Bautista, Miguel Rivera	\N	\N	\N	881 Bonifacio St.	San Cristo	\N	Cavite	\N	\N	\N	2026-08-18 13:28:53	2026-08-20 00:52:21	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Catholic	\N	Domingo, John Paul Marquez	\N	\N	Aguilar, Hannah Cruz	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
18	\N	2026-00011	149959838647	Daniel Bautista	\N	Gonzales	\N	2013-12-31	Male	2026-2027	Grade 11	STEM	13	temporarily_enrolled	Bautista, Miguel Rivera	\N	\N	\N	389 Rizal St.	San Cristo	\N	Cavite	\N	\N	\N	2026-08-18 13:28:54	2026-08-20 00:52:21	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Catholic	\N	Espino, Vince Fernandez	\N	\N	Aguilar, Hannah Cruz	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
6	19	2026-00001	107922100774	Jeneva	\N	ybanez	\N	2019-07-13	Female	2026-2027	Grade 7	\N	15	officially_enrolled	Jeneva Mother	Mother	09473829288	orquiola.jennyjoy.kld@gmail.com	123 mabini	San mateo	Dasmarinas	Cavite	4114	1	2	2026-08-12 23:27:18	2026-08-20 15:48:26	\N	\N	dropped	new	\N	\N	\N	\N	not_on_file	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	admission
16	\N	2026-00009	150608951738	John Paul Navarro	\N	Fernandez	\N	2012-08-31	Male	2026-2027	Grade 11	STEM	13	temporarily_enrolled	Bautista, Miguel Rivera	\N	\N	\N	689 Bonifacio St.	San Cristo	\N	Cavite	\N	\N	\N	2026-08-18 13:28:51	2026-08-20 10:55:44	\N	\N	active	\N	promoted	Ana Reyes	2026-08-20 07:02:55	\N	requested	\N	\N	\N	Catholic	\N	Castillo, John Paul Aquino	\N	\N	Aguilar, Hannah Cruz	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
12	\N	2026-00005	107922100774	Mia jhoy	\N	Pabia	\N	2013-03-07	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	Mias Mother	Mother	09473829288	orquiolajennyjoy@gmail.com	blk 12 lot 7	san disnisio	Dasma	Cavite	4114	26	\N	2026-08-15 01:39:30	2026-08-20 00:52:21	\N	\N	active	new	\N	\N	\N	\N	on_file	\N	Dasma	Filipino	Roman Catholic	Tagalog	Mias Father	n/a	09473829288	Mias Mother	n/a	09473829288	\N	\N	\N	\N	\N	import
24	\N	2026-00016	109283740004	Christian James Gonzales	\N	Dela Cruz	\N	2012-01-18	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9204567894	\N	Phase 1 Block 8	Sampaloc I	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:17	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Dela Cruz, Joseph Gonzales	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
13	\N	2026-00006	107922100774	Pabia,	Mia	jhoy	\N	2007-07-12	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	dasdasd	Father	09473829288	orquiolajennyjoy@gmail.com	dasdsad	asdasd	sdasd	asdasd	1123	27	\N	2026-08-15 02:13:13	2026-08-20 00:52:21	\N	\N	active	new	\N	\N	\N	\N	on_file	\N	sadas	Filipino	Roman Catholic	Tagalog	dasdasd	asdasd	09473829288	asdasd	dsad	09473829288	\N	\N	\N	\N	\N	admission
19	\N	2026-00012	107922100779	Samantha	\N	Tiozon	\N	2015-01-23	Female	2026-2027	Grade 11	STEM	13	temporarily_enrolled	\N	\N	\N	\N	Purok 1	San meteo	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 06:32:03	2026-08-20 14:43:21	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	6	\N	Sam Sam father	\N	\N	Sam Sama Mother	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
15	\N	2026-00008	142994225206	Dinne Rhose Evengelista	\N	Balaoro	\N	2002-09-11	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	Bautista, Miguel Rivera	\N	\N	\N	blk 12	San Cristo	Dasmarinas	Cavite	\N	\N	\N	2026-08-18 13:28:49	2026-08-20 12:26:14	2026-08-20 12:26:14	3	active	\N	\N	\N	\N	\N	on_file	\N	\N	\N	Catholic	\N	Bautista, Miguel Rivera	\N	\N	Bautista, Miguel Rivera	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
21	\N	2026-00013	109283740001	Juan Pedro Santos	\N	Aquino	\N	2012-03-12	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9171234561	\N	Block 4 Lot 12	San Jose	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:10	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Aquino, Roberto Santos	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
22	\N	2026-00014	109283740002	Mark Anthony Cruz	\N	Bautista	\N	2011-07-25	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9182345672	\N	Purok 3	Salitran II	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:13	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	Tagalog	Bautista, Antonio Cruz	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
23	\N	2026-00015	109283740003	Gabriel Mateo Dela Rosa	\N	Cruz	\N	2011-11-05	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9193456783	\N	145 Main Street	Sabang	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:15	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Cruz, Ferdinand Dela Rosa	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
25	\N	2026-00017	109283740005	Angelo Rafael Mendoza	\N	Garcia	\N	2011-09-30	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9215678905	\N	Lot 5 Sitio Acacia	Paliparan III	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:19	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Iglesia ni Cristo	Tagalog	Garcia, Ricardo Mendoza	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
26	\N	2026-00018	109283740006	Ethan Kyle Reyes	\N	Gonzales	\N	2012-04-14	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9226789016	\N	#22 Sampaguita St.	Burol I	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:21	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Gonzales, Manuel Reyes	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
27	\N	2026-00019	109283740007	Joshua Miguel Torres	\N	Mercado	\N	2011-08-08	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9237890127	\N	Block 12 Lot 3	Victoria Reyes	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:23	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	Tagalog	Mercado, Arthur Torres	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
28	\N	2026-00020	109283740008	Nathaniel David Flores	\N	Ramos	\N	2012-02-22	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9248901238	\N	Purok 1	Zone I	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:25	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Ramos, Eduardo Flores	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
29	\N	2026-00021	109283740009	Paolo Luis Fernandez	\N	Santos	\N	2011-12-10	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9259012349	\N	88 Mabini St.	Langkaan I	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:27	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Santos, Mario Fernandez	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
30	\N	2026-00022	109283740010	Daniel Joseph Diaz	\N	Villanueva	\N	2012-06-03	Male	2026-2027	Grade 7	\N	15	temporarily_enrolled	Diaz, Remedios Villanueva	Grandmother	9260123450	\N	Block 2 Lot 15	Salawag	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:29	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Seventh-day Adventist	Tagalog	\N	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
31	\N	2026-00023	109283740011	Sofia Isabel Castelo	\N	Abad	\N	2012-05-15	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9271234562	\N	Block 9 Lot 20	San Jose	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:31	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Abad, Tomas Castelo	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
32	\N	2026-00024	109283740012	Bea Patricia Morales	\N	Castillo	\N	2011-10-28	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9282345673	\N	Purok 4	Salitran I	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:33	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Castillo, Jorge Morales	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
33	\N	2026-00025	109283740013	Andrea Nicole Santos	\N	De Leon	\N	2012-03-04	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9293456784	\N	56 Rizal Avenue	Sabang	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:35	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	Tagalog	De Leon, Patrick Santos	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
34	\N	2026-00026	109283740014	Samantha Chloe Dizon	\N	Flores	\N	2011-07-19	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9304567895	\N	Phase 2 Block 11	Sampaloc IV	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:37	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Flores, Christopher Dizon	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
35	\N	2026-00027	109283740015	Alyssa Marie Roxas	\N	Mendoza	\N	2011-11-12	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9315678906	\N	Lot 8 Sitio Kamagong	Paliparan II	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:39	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Iglesia ni Cristo	Tagalog	Mendoza, Ramon Roxas	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
36	\N	2026-00028	109283740016	Camille Grace Soriano	\N	Navarro	\N	2012-01-23	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9326789017	\N	#10 Ilang-Ilang St.	Burol II	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:41	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Navarro, Benjamin Soriano	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
37	\N	2026-00029	109283240017	Katrina Jane Miranda	\N	Reyes	\N	2011-09-08	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9337890128	\N	Block 7 Lot 5	San Antonio	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:43	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	Tagalog	Reyes, Danilo Miranda	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
38	\N	2026-00030	109283740017	Erika Mae Villanueva	\N	Salcedo	\N	2012-04-30	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9348901239	\N	Purok 2	Zone II	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:45	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Salcedo, Victor Villanueva	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
39	\N	2026-00031	109284740017	Maria Althea Bonifacio	\N	Torres	\N	2011-08-17	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	\N	\N	9359012350	\N	102 Bonifacio St.	Langkaan II	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:47	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	Torres, Gabriel Bonifacio	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
40	\N	2026-00032	189283740017	Chloe Abigail Cruz	\N	Valenzuela	\N	2012-02-09	Female	2026-2027	Grade 7	\N	15	temporarily_enrolled	Cruz, Elena Valenzuela	Aunt	9359012350	\N	Block 15 Lot 4	Salawag	Dasmarinas	Cavite	\N	\N	\N	2026-08-20 14:41:49	2026-08-20 14:43:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	Tagalog	\N	\N	\N	\N	\N	\N	\N	N/A	\N	\N	\N	import
42	\N	2026-00034	109283740022	Mark Anthony III Cruz	\N	Bautista	\N	2011-07-25	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Block 4 Lot 12	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:09	2026-08-20 15:30:09	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Bautista, Antonio II Cruz	\N	\N	Cruz, Elena Reyes	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
43	\N	2026-00035	109283740023	Gabriel Mateo Dela Rosa	\N	Cruz	\N	2011-11-05	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Purok 3	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:11	2026-08-20 15:30:11	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	\N	Cruz, Ferdinand Dela Rosa	\N	\N	Dela Rosa, Teresa Ramos	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
44	\N	2026-00036	109283740024	Christian James Gonzales	\N	Dela Cruz	\N	2012-01-18	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	145 Main Street	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:13	2026-08-20 15:30:13	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Dela Cruz, Joseph Gonzales	\N	\N	Gonzales, Maricar Lopez	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
45	\N	2026-00037	109283740025	Angelo Rafael Jr. Mendoza	\N	Garcia	\N	2011-09-30	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Phase 1 Block 8	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:15	2026-08-20 15:30:15	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Garcia, Angelo Sr. Mendoza	\N	\N	Mendoza, Beatriz Ramos	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
46	\N	2026-00038	109283740026	Ethan Kyle Reyes	\N	Gonzales	\N	2012-04-14	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Lot 5 Sitio Acacia	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:17	2026-08-20 15:30:17	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Iglesia ni Cristo	\N	Gonzales, Manuel Reyes	\N	\N	Reyes, Lilia Fernando	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
47	\N	2026-00039	109283740027	Joshua Miguel Torres	\N	Mercado	\N	2011-08-08	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	#22 Sampaguita St.	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:19	2026-08-20 15:30:19	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Mercado, Arthur Torres	\N	\N	Torres, Sofia Castro	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
48	\N	2026-00040	109283740028	Nathaniel David Flores	\N	Ramos	\N	2012-02-22	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Block 12 Lot 3	San Antonio II	\N	cavite	\N	\N	\N	2026-08-20 15:30:22	2026-08-20 15:30:22	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	\N	Ramos, Eduardo Flores	\N	\N	Flores, Angela Valenzuela	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
49	\N	2026-00041	109283740029	Paolo Luis Fernandez	\N	Santos	\N	2011-12-10	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Purok 1	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:24	2026-08-20 15:30:24	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Santos, Mario Fernandez	\N	\N	Fernandez, Grace Perez	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
50	\N	2026-00042	109283740030	Daniel Joseph Diaz	\N	Villanueva	\N	2012-06-03	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	Diaz, Remedios Villanueva	\N	\N	\N	88 Mabini St.	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:26	2026-08-20 15:30:26	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	\N	\N	\N	\N	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
51	\N	2026-00043	109283740031	Sofia Isabel Castelo	\N	Aquino	\N	2012-05-15	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Block 2 Lot 15	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:28	2026-08-20 15:30:28	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Seventh-day Adventist	\N	Aquino, Tomas Castelo	\N	\N	Castelo, Cristina Navarro	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
52	\N	2026-00044	109283740032	Bea Patricia Morales	\N	Castillo	\N	2011-10-28	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Block 9 Lot 20	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:30	2026-08-20 15:30:30	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Castillo, Jorge Morales	\N	\N	Morales, Evelyn Gomez	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
53	\N	2026-00045	109283740033	Andrea Nicole Santos	\N	De Leon	\N	2012-03-04	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Purok 4	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:32	2026-08-20 15:30:32	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	De Leon, Patrick Santos	\N	\N	Santos, Lorna Alcantara	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
54	\N	2026-00046	109283740034	Samantha Chloe Dizon	\N	Flores	\N	2011-07-19	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	56 Rizal Avenue	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:34	2026-08-20 15:30:34	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	\N	Flores, Christopher Dizon	\N	\N	Dizon, Michelle Aguilar	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
55	\N	2026-00047	109283740035	Alyssa Marie Roxas	\N	Mendoza	\N	2011-11-12	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Phase 2 Block 11	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:37	2026-08-20 15:30:37	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Mendoza, Ramon Roxas	\N	\N	Roxas, Divina Ilustre	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
56	\N	2026-00048	109283740036	Camille Grace Soriano	\N	Navarro	\N	2012-01-23	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Lot 8 Sitio Kamagong	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:39	2026-08-20 15:30:39	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Iglesia ni Cristo	\N	Navarro, Benjamin Soriano	\N	\N	Soriano, Karen Pascual	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
57	\N	2026-00049	109283740037	Katrina Jane Miranda	\N	Reyes	\N	2011-09-08	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	#10 Ilang-Ilang St.	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:41	2026-08-20 15:30:41	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Reyes, Danilo Miranda	\N	\N	Miranda, Rosemarie Enriquez	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
58	\N	2026-00050	109283740038	Erika Mae Villanueva	\N	Salcedo	\N	2012-04-30	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Block 7 Lot 5	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:43	2026-08-20 15:30:43	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Christian	\N	Salcedo, Victor Villanueva	\N	\N	Villanueva, Gina Pineda	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
59	\N	2026-00051	109283740039	Maria Althea Bonifacio	\N	Torres	\N	2011-08-17	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	Purok 2	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:45	2026-08-20 15:30:45	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	Torres, Gabriel Bonifacio	\N	\N	Bonifacio, Rowena Rivera	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
60	\N	2026-00052	109283740040	Chloe Abigail Cruz	\N	Valenzuela	\N	2012-02-09	Female	2026-2027	Grade 11	STEM	13	officially_enrolled	Cruz, Elena Valenzuela	\N	\N	\N	102 Bonifacio St.	San Jose	\N	cavite	\N	\N	\N	2026-08-20 15:30:47	2026-08-20 15:30:47	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Roman Catholic	\N	\N	\N	\N	\N	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
61	45	2026-00053	107922100774	Jenny Joy	Azores	Orquiola	\N	2005-07-23	Female	2026-2027	Grade 11	stem	\N	officially_enrolled	Conrado Orquiola	Father	09473829288	orquiolajennyjoy@gmail.com	blk 12 lot 25	Brgy. San dionision	Dasmarinas	Cavite	4114	36	30	2026-08-23 13:36:54	2026-08-23 13:36:57	\N	\N	active	new	\N	\N	\N	\N	on_file	\N	Dasmarinas Cavite	Filipino	Roman Catholic	Tagalog	Conrado Orquiola	n/a	09473829288	Ruby Azores	n/a	09473829288	\N	\N	\N	\N	\N	admission
41	\N	2026-00033	109283740021	Juan Pedro Jr. Santos	\N	Abad	\N	2012-03-12	Male	2026-2027	Grade 11	STEM	13	officially_enrolled	\N	\N	\N	\N	House No./ Street/ Sitio/ Purok	San Jose	Dasmariñas	cavite	\N	\N	\N	2026-08-20 15:30:07	2026-08-24 15:11:35	\N	\N	active	\N	\N	\N	\N	\N	not_on_file	\N	\N	\N	Religious Affiliation	\N	Abad, Juan Sr. Santos	\N	\N	Santos, Maria Clara Dela Cruz	\N	\N	\N	\N	ACADEMIC TRACK	\N	term1	import
\.


--
-- Data for Name: accounting_charges; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."accounting_charges" ("id", "reference", "student_id", "academic_year", "origin", "origin_id", "description", "amount", "waived_at", "waived_by", "waiver_reason", "waiver_authority", "voided_at", "voided_by", "void_reason", "posted_by", "created_at", "updated_at") FROM stdin;
2	CHG-26-00002	13	2026-2027	canteen	1	Outstanding canteen balance	20	\N	\N	\N	\N	\N	\N	\N	8	2026-08-16 14:44:30	2026-08-16 14:44:30
1	CHG-26-00001	13	2026-2027	library	1	Lost: Noli me tangere	1500	2026-08-20 14:18:18	7	dhad ashd ahsd d ad asd	School Head	\N	\N	\N	10	2026-08-16 10:49:04	2026-08-20 14:18:18
\.


--
-- Data for Name: accounting_charge_payments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."accounting_charge_payments" ("id", "or_number", "accounting_charge_id", "amount", "method", "reference_no", "remarks", "received_by", "paid_at", "voided_at", "voided_by", "void_reason", "created_at", "updated_at") FROM stdin;
1	MR-26-00001	2	20	cash	\N	\N	7	2026-08-16 15:03:23	\N	\N	\N	2026-08-16 15:03:23	2026-08-16 15:03:23
\.


--
-- Data for Name: admission_assessments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."admission_assessments" ("id", "admission_application_id", "grade_label", "tuition", "other_fees", "subsidy_type", "subsidy_amount", "shs_voucher_category", "net_tuition", "net_total", "payment_plan", "downpayment_required", "installment_count", "installment_amount", "remarks", "assessed_by", "assessed_at", "cleared_at", "cleared_by", "created_at", "updated_at") FROM stdin;
3	19	Grade 7	31000	1500	esc	9000	\N	22000	23500	annual	1500	0	0	\N	7	2026-08-12 23:24:34	2026-08-12 23:24:54	7	2026-08-12 23:24:34	2026-08-12 23:24:54
9	34	Grade 9	34000	1500	\N	0	\N	34000	35500	semestral	8300	1	27200	\N	7	2026-08-17 02:39:52	2026-08-17 03:22:00	7	2026-08-17 02:39:52	2026-08-17 03:22:00
10	45	Grade 11	17500	2000	shs_voucher	17500	ABC	0	2000	quarterly	2000	0	0	\N	7	2026-08-23 13:33:30	2026-08-23 13:33:54	7	2026-08-23 13:33:30	2026-08-23 13:33:54
11	43	Grade 1	22000	2500	\N	0	\N	22000	24500	annual	6900	0	0	\N	7	2026-08-24 16:45:45	2026-08-24 16:46:14	7	2026-08-24 16:45:45	2026-08-24 16:46:14
\.


--
-- Data for Name: admission_documents; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."admission_documents" ("id", "admission_application_id", "doc_key", "original_name", "path", "mime_type", "size", "to_follow", "status", "remarks", "created_at", "updated_at", "to_follow_reason", "to_follow_expected_at", "to_follow_deadline", "to_follow_decline_reason", "requires_affidavit", "affidavit_status", "affidavit_path", "affidavit_original_name", "affidavit_remarks", "flag_reason", "verified_at", "verified_by", "to_follow_deadline_set_by", "to_follow_deadline_set_at", "received_at", "received_by", "received_without_copy", "last_reminder_day", "last_reminder_sent_at", "adviser_presented_at", "adviser_presented_by", "adviser_presented_kind", "adviser_presented_note", "student_id", "source") FROM stdin;
68	34	sf9	\N	\N	\N	\N	f	verified_original	\N	2026-08-17 02:36:43	2026-08-17 02:36:43	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-17 02:36:43	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
70	34	moral	\N	\N	\N	\N	f	verified_original	\N	2026-08-17 02:37:07	2026-08-17 02:37:07	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-17 02:37:07	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
64	34	psa	\N	\N	\N	\N	f	verified_original	\N	2026-08-17 02:36:34	2026-08-17 02:36:34	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-17 02:36:34	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
65	34	photo	\N	\N	\N	\N	f	verified_original	\N	2026-08-17 02:36:36	2026-08-17 02:36:36	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-17 02:36:36	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
17	19	psa	Application Form — MMSC-2026-00001.pdf	admission-documents/19/G8KPEzgmJPbDQEMnsU9nPzhpoUIitu1tyjd1fD5D.pdf	application/pdf	277905	f	verified_original	\N	2026-08-12 23:17:17	2026-08-12 23:22:19	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-12 23:22:19	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
18	19	photo	Module 2 - Org and Struct Mgmt (1).pdf	admission-documents/19/cUvwgfY7N2nT19pC1nHQiortzTceXkUqv4IZBLAb.pdf	application/pdf	2834733	f	verified_original	\N	2026-08-12 23:17:20	2026-08-12 23:22:22	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-12 23:22:22	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
19	19	sf9	MMSC_Application_Form (1).pdf	admission-documents/19/ECHpzZCcYERZnJOUp2i1DykeGf4BA7I5MQJZAFO3.pdf	application/pdf	248237	f	verified_original	\N	2026-08-12 23:17:26	2026-08-12 23:22:25	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-12 23:22:25	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
20	19	esc	Module 2 - Org and Struct Mgmt (1).pdf	admission-documents/19/bw7lOqzaojASAxdz4lJLin6sVSromqd5ZGk0bpq6.pdf	application/pdf	2834733	f	verified_original	\N	2026-08-12 23:17:47	2026-08-12 23:22:28	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-12 23:22:28	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
90	43	sf9	\N	\N	\N	\N	f	verified_original	\N	2026-08-19 07:20:11	2026-08-19 07:20:11	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-19 07:20:10	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
91	43	photo	\N	\N	\N	\N	f	verified_original	\N	2026-08-19 07:20:16	2026-08-19 07:20:16	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-19 07:20:16	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
92	43	psa	\N	\N	\N	\N	f	verified_original	\N	2026-08-19 07:20:19	2026-08-19 07:20:19	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-19 07:20:19	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
116	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:22	2026-08-20 14:41:22	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	26	import
117	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:24	2026-08-20 14:41:24	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	27	import
118	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:24	2026-08-20 14:41:24	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	27	import
74	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:51	2026-08-18 13:28:51	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	16	import
75	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:52	2026-08-18 13:28:52	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	16	import
76	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:52	2026-08-18 13:28:52	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	16	import
77	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:53	2026-08-18 13:28:53	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	17	import
78	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:53	2026-08-18 13:28:53	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	17	import
79	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:54	2026-08-18 13:28:54	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	17	import
80	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:55	2026-08-18 13:28:55	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	18	import
81	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:55	2026-08-18 13:28:55	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	18	import
82	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-18 13:28:56	2026-08-18 13:28:56	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	18	import
93	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 06:32:03	2026-08-20 06:32:03	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	19	import
94	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 06:32:04	2026-08-20 06:32:04	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	19	import
95	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 06:32:04	2026-08-20 06:32:04	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	19	import
119	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:24	2026-08-20 14:41:24	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	27	import
120	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:26	2026-08-20 14:41:26	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	28	import
121	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:26	2026-08-20 14:41:26	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	28	import
71	\N	psa	\N	\N	\N	\N	f	verified_original	\N	2026-08-18 13:28:49	2026-08-20 12:25:45	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-20 12:25:45	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	15	import
72	\N	photo	\N	\N	\N	\N	f	verified_original	\N	2026-08-18 13:28:50	2026-08-20 12:25:51	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-20 12:25:51	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	15	import
73	\N	sf9	\N	\N	\N	\N	f	verified_original	\N	2026-08-18 13:28:50	2026-08-20 12:26:05	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-20 12:26:05	3	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	15	import
99	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:10	2026-08-20 14:41:10	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	21	import
100	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:10	2026-08-20 14:41:10	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	21	import
101	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:11	2026-08-20 14:41:11	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	21	import
102	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:13	2026-08-20 14:41:13	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	22	import
103	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:14	2026-08-20 14:41:14	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	22	import
104	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:14	2026-08-20 14:41:14	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	22	import
105	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:15	2026-08-20 14:41:15	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	23	import
106	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:16	2026-08-20 14:41:16	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	23	import
107	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:16	2026-08-20 14:41:16	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	23	import
108	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:17	2026-08-20 14:41:17	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	24	import
109	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:18	2026-08-20 14:41:18	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	24	import
110	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:18	2026-08-20 14:41:18	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	24	import
111	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:20	2026-08-20 14:41:20	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	25	import
112	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:20	2026-08-20 14:41:20	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	25	import
113	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:20	2026-08-20 14:41:20	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	25	import
114	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:22	2026-08-20 14:41:22	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	26	import
115	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:22	2026-08-20 14:41:22	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	26	import
122	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:26	2026-08-20 14:41:26	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	28	import
123	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:28	2026-08-20 14:41:28	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	29	import
124	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:28	2026-08-20 14:41:28	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	29	import
125	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:28	2026-08-20 14:41:28	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	29	import
126	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:30	2026-08-20 14:41:30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	30	import
127	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:30	2026-08-20 14:41:30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	30	import
128	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:30	2026-08-20 14:41:30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	30	import
129	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:32	2026-08-20 14:41:32	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	31	import
130	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:32	2026-08-20 14:41:32	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	31	import
131	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:32	2026-08-20 14:41:32	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	31	import
132	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:34	2026-08-20 14:41:34	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	32	import
133	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:34	2026-08-20 14:41:34	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	32	import
134	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:34	2026-08-20 14:41:34	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	32	import
135	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:36	2026-08-20 14:41:36	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	33	import
136	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:36	2026-08-20 14:41:36	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	33	import
137	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:36	2026-08-20 14:41:36	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	33	import
138	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:38	2026-08-20 14:41:38	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	34	import
139	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:38	2026-08-20 14:41:38	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	34	import
140	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:38	2026-08-20 14:41:38	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	34	import
141	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:40	2026-08-20 14:41:40	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	35	import
142	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:40	2026-08-20 14:41:40	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	35	import
143	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:40	2026-08-20 14:41:40	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	35	import
144	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:42	2026-08-20 14:41:42	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	36	import
145	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:42	2026-08-20 14:41:42	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	36	import
146	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:42	2026-08-20 14:41:42	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	36	import
147	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:44	2026-08-20 14:41:44	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	37	import
148	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:44	2026-08-20 14:41:44	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	37	import
149	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:44	2026-08-20 14:41:44	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	37	import
150	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:45	2026-08-20 14:41:45	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	38	import
151	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:46	2026-08-20 14:41:46	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	38	import
152	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:46	2026-08-20 14:41:46	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	38	import
153	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:47	2026-08-20 14:41:47	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	39	import
154	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:48	2026-08-20 14:41:48	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	39	import
155	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:48	2026-08-20 14:41:48	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	39	import
156	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:49	2026-08-20 14:41:49	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	40	import
157	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:50	2026-08-20 14:41:50	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	40	import
158	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 14:41:50	2026-08-20 14:41:50	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	40	import
159	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:07	2026-08-20 15:30:07	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	41	import
160	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:08	2026-08-20 15:30:08	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	41	import
161	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:08	2026-08-20 15:30:08	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	41	import
162	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:09	2026-08-20 15:30:09	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	42	import
163	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:10	2026-08-20 15:30:10	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	42	import
164	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:10	2026-08-20 15:30:10	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	42	import
165	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:11	2026-08-20 15:30:11	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	43	import
166	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:12	2026-08-20 15:30:12	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	43	import
167	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:12	2026-08-20 15:30:12	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	43	import
168	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:13	2026-08-20 15:30:13	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	44	import
169	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:14	2026-08-20 15:30:14	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	44	import
170	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:14	2026-08-20 15:30:14	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	44	import
171	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:15	2026-08-20 15:30:15	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	45	import
172	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:16	2026-08-20 15:30:16	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	45	import
173	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:16	2026-08-20 15:30:16	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	45	import
174	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:17	2026-08-20 15:30:17	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	46	import
175	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:18	2026-08-20 15:30:18	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	46	import
176	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:18	2026-08-20 15:30:18	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	46	import
177	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:20	2026-08-20 15:30:20	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	47	import
178	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:20	2026-08-20 15:30:20	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	47	import
179	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:21	2026-08-20 15:30:21	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	47	import
180	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:22	2026-08-20 15:30:22	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	48	import
181	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:23	2026-08-20 15:30:23	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	48	import
182	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:23	2026-08-20 15:30:23	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	48	import
183	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:25	2026-08-20 15:30:25	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	49	import
184	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:25	2026-08-20 15:30:25	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	49	import
185	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:25	2026-08-20 15:30:25	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	49	import
186	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:27	2026-08-20 15:30:27	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	50	import
187	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:27	2026-08-20 15:30:27	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	50	import
188	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:27	2026-08-20 15:30:27	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	50	import
189	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:29	2026-08-20 15:30:29	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	51	import
190	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:29	2026-08-20 15:30:29	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	51	import
191	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:29	2026-08-20 15:30:29	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	51	import
192	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:31	2026-08-20 15:30:31	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	52	import
193	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:31	2026-08-20 15:30:31	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	52	import
194	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:31	2026-08-20 15:30:31	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	52	import
195	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:33	2026-08-20 15:30:33	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	53	import
196	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:33	2026-08-20 15:30:33	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	53	import
197	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:33	2026-08-20 15:30:33	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	53	import
198	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:35	2026-08-20 15:30:35	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	54	import
199	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:35	2026-08-20 15:30:35	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	54	import
200	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:36	2026-08-20 15:30:36	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	54	import
201	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:37	2026-08-20 15:30:37	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	55	import
202	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:37	2026-08-20 15:30:37	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	55	import
203	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:38	2026-08-20 15:30:38	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	55	import
204	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:39	2026-08-20 15:30:39	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	56	import
205	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:39	2026-08-20 15:30:39	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	56	import
206	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:40	2026-08-20 15:30:40	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	56	import
207	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:41	2026-08-20 15:30:41	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	57	import
208	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:41	2026-08-20 15:30:41	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	57	import
209	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:42	2026-08-20 15:30:42	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	57	import
210	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:43	2026-08-20 15:30:43	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	58	import
211	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:44	2026-08-20 15:30:44	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	58	import
212	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:44	2026-08-20 15:30:44	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	58	import
213	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:46	2026-08-20 15:30:46	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	59	import
214	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:46	2026-08-20 15:30:46	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	59	import
215	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:47	2026-08-20 15:30:47	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	59	import
216	\N	psa	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:48	2026-08-20 15:30:48	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	60	import
217	\N	photo	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:48	2026-08-20 15:30:48	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	60	import
218	\N	sf9	\N	\N	\N	\N	f	pending	\N	2026-08-20 15:30:48	2026-08-20 15:30:48	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	60	import
219	45	psa	BSIS-Programs-of-Study-2023-2024_Student-prospectus.pdf	admission-documents/45/yNx2ap2448vLVEk2V8ezR9ykgY7kZik2iQTacw2v.pdf	application/pdf	271641	f	verified_original	\N	2026-08-23 13:21:31	2026-08-23 13:30:29	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-23 13:30:29	30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
220	45	photo	BSIS-Programs-of-Study-2023-2024_Student-prospectus.pdf	admission-documents/45/6rsCBv2DxHjhToHbJmiZg37GgznpPUradXKveQoN.pdf	application/pdf	271641	f	verified_original	\N	2026-08-23 13:21:39	2026-08-23 13:30:36	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-23 13:30:36	30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
221	45	sf9	AlagaVerse_OrgChart_Blueprint.png	admission-documents/45/NFWuAsRtzfcACNiMuoSqZohzRiFWUOUT2wIhi6EY.png	image/png	437051	f	verified_original	\N	2026-08-23 13:21:54	2026-08-23 13:30:44	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-23 13:30:44	30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
222	45	voucher	CAPSTONE  - Case Study (1).jpeg	admission-documents/45/a9UuoDh9kUOjd5306yhhzSUK0AexQtHLV5IYMhPc.jpg	image/jpeg	1324484	f	verified_original	\N	2026-08-23 13:22:07	2026-08-23 13:30:51	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-23 13:30:51	30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
224	46	photo	a9750f32-29ed-4667-bcf3-4c0899f05b3f.jpg	admission-documents/46/2QATyVejXSZvxM3QgGZl1UoaKKCKl4cuujEDyX7u.jpg	image/jpeg	66903	f	verified_digital	\N	2026-08-24 15:27:57	2026-08-24 15:29:01	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-24 15:29:01	30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
223	46	psa	a9750f32-29ed-4667-bcf3-4c0899f05b3f.jpg	admission-documents/46/YBLEWbCiiHENJDemx0t1FjvFEU55I8CHHAf2KvrG.jpg	image/jpeg	66903	f	verified_digital	\N	2026-08-24 15:27:46	2026-08-24 15:29:01	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-24 15:29:01	30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
225	46	sf9	a9750f32-29ed-4667-bcf3-4c0899f05b3f.jpg	admission-documents/46/6g0YIxUExGjNK6CaqnCXlk4GH0PCW3IPro3uSrsF.jpg	image/jpeg	66903	f	verified_digital	\N	2026-08-24 15:28:04	2026-08-24 15:29:01	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	2026-08-24 15:29:01	30	\N	\N	\N	\N	f	\N	\N	\N	\N	\N	\N	\N	admission
\.


--
-- Data for Name: admission_payments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."admission_payments" ("id", "admission_application_id", "admission_assessment_id", "or_number", "amount", "method", "reference", "particular", "paid_at", "recorded_by", "remarks", "created_at", "updated_at") FROM stdin;
3	19	3	OR-26-00002	1500	Cash	\N	Admission down payment	2026-08-12 23:24:41	7	\N	2026-08-12 23:24:41	2026-08-12 23:24:41
8	34	9	OR-26-00004	8300	Cash	\N	Admission down payment	2026-08-17 03:21:36	7	\N	2026-08-17 03:21:36	2026-08-17 03:21:36
9	45	10	OR-26-00005	2000	Cash	\N	Admission down payment	2026-08-23 13:33:38	7	\N	2026-08-23 13:33:38	2026-08-23 13:33:38
10	43	11	OR-26-00006	6900	Cash	\N	Admission down payment	2026-08-24 16:45:52	7	\N	2026-08-24 16:45:52	2026-08-24 16:45:52
\.


--
-- Data for Name: school_calendar_dates; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."school_calendar_dates" ("id", "date", "type", "label", "created_by", "created_at", "updated_at", "ends_on", "grade_band", "is_public", "note", "academic_year") FROM stdin;
2	2026-08-23	enrollment_period	Enrollment week	30	2026-08-23 12:05:07	2026-08-23 12:05:07	2026-08-26	elementary	t	\N	2026-2027
3	2026-04-23	school_holiday	Math Olympiad	30	2026-08-23 12:06:17	2026-08-23 12:06:17	\N	jhs	t	\N	2026-2027
4	2026-09-23	school_holiday	Sports Festival	30	2026-08-23 12:06:51	2026-08-23 12:06:51	\N	\N	t	\N	2026-2027
5	2026-08-01	holiday	Midyear Faculty Assembly	30	2026-08-23 12:07:24	2026-08-23 12:07:24	\N	\N	t	\N	2026-2027
\.


--
-- Data for Name: announcements; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."announcements" ("id", "headline", "message", "category", "visibility", "publish_on", "show_until", "pinned", "attachments", "school_calendar_date_id", "academic_year", "created_by", "created_at", "updated_at") FROM stdin;
2	We are excited to announce that Enrollment for My Messiah School of Cavite is now open!	The enrollment period runs from August 25 to September 10. New students, transferees, and returning students are encouraged to complete their registration early to secure their slots. Please submit all required documents to the Admissions Office.	enrollment	["website"]	2026-08-23	2026-09-26	t	\N	\N	\N	30	2026-08-23 12:02:44	2026-08-23 12:02:44
3	Holiday Notice	School Name will be closed on August 30 in observance of National Heroes Day. Classes will resume on August 31.	holiday	["family"]	2026-08-23	2026-08-26	f	\N	\N	\N	30	2026-08-23 12:03:45	2026-08-23 12:03:45
\.


--
-- Data for Name: audit_logs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."audit_logs" ("id", "actor_id", "actor_name", "actor_role", "action", "subject", "kind", "severity", "created_at") FROM stdin;
31	4	Ramon Santos	Principal	Account created	Cheryl A. Domingo - Teacher, Grade 7 Bonifacio	account	success	2026-08-04 15:17:40
32	3	Ana Reyes	Registrar	Role change requested	Mark Anthony Sy - add Class Adviser sign-off, Grade 5 Mabini	role	info	2026-08-05 15:17:40
33	\N	System	Automated	Account auto-locked	Annalyn P. Reyes - 10 failed sign-in attempts	security	warning	2026-08-06 15:17:40
34	4	Ramon Santos	Super Admin	Permission changed	Cashier role - granted Collect Payments (Full access)	permission	info	2026-08-07 15:17:41
35	4	Ramon Santos	Super Admin	Deactivation approved	Ronel T. Aquino - resigned 30 Jun 2026	account	critical	2026-08-08 15:17:41
36	4	Ramon Santos	Super Admin	School configuration changed	S.Y. 2026-2027 enrollment window updated	system	info	2026-08-09 15:17:41
50	3	Ana Reyes	registrar	Verified digital copy of psa	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:21:08
51	3	Ana Reyes	registrar	Verified digital copy of photo	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:21:11
52	3	Ana Reyes	registrar	Approved To Follow for sf9 (due 2026-08-17)	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:21:37
53	3	Ana Reyes	registrar	Verified Affidavit of Undertaking for sf9	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:23:05
54	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:23:49
55	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:24:29
56	7	Carlos Mendoza	accounting	Assessment drawn up — Annual (full payment), due ₱2,000	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:26:08
57	7	Carlos Mendoza	accounting	Payment received OR-26-00001 — ₱2,000 (Cash)	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:26:23
58	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00001 — jenny joy azores orquiola	admission	info	2026-08-11 15:26:40
59	3	Ana Reyes	registrar	Enrolled temporarily — outstanding document still tracked	MMSC-2026-00001 — jenny joy azores orquiola	admission	warning	2026-08-11 15:27:53
63	3	Ana Reyes	registrar	Verified digital copy of psa	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:18:59
64	3	Ana Reyes	registrar	Verified digital copy of photo	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:19:07
65	3	Ana Reyes	registrar	Verified digital copy of esc	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:19:10
66	3	Ana Reyes	registrar	Verified digital copy of sf9	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:21:36
67	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:21:59
68	3	Ana Reyes	registrar	Verified original copy of psa	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:22:19
69	3	Ana Reyes	registrar	Verified original copy of photo	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:22:22
70	3	Ana Reyes	registrar	Verified original copy of sf9	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:22:25
71	3	Ana Reyes	registrar	Verified original copy of esc	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:22:28
72	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:22:39
73	7	Carlos Mendoza	accounting	Assessment drawn up — Annual (full payment), due ₱1,500	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:24:34
74	7	Carlos Mendoza	accounting	Payment received OR-26-00002 — ₱1,500 (Cash)	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:24:50
75	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:25:01
76	3	Ana Reyes	registrar	Officially enrolled — student record created, portal access issued	MMSC-2026-00002 — Jeneva ybanez	admission	info	2026-08-12 23:27:26
77	3	Ana Reyes	registrar	Created section Grade 7 — Rose	Sectioning · 2026-2027	sectioning	info	2026-08-12 23:28:41
78	3	Ana Reyes	registrar	1 learner(s) assigned to Grade 7 — Rose	Sectioning · 2026-2027	sectioning	info	2026-08-12 23:28:53
79	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-12 23:28:55
82	3	Ana Reyes	registrar	Verified digital copy of psa	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:48:14
83	3	Ana Reyes	registrar	Verified digital copy of photo	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:48:21
84	3	Ana Reyes	registrar	Approved To Follow for sf9 (due 2026-08-29)	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:48:40
85	3	Ana Reyes	registrar	Verified Affidavit of Undertaking for sf9	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:51:50
86	3	Ana Reyes	registrar	Verified digital copy of voucher	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:52:00
87	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:52:22
88	3	Ana Reyes	registrar	Verified digital copy of psa	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:52:31
89	3	Ana Reyes	registrar	Verified original copy of psa	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:53:03
90	3	Ana Reyes	registrar	Verified original copy of photo	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:53:06
91	3	Ana Reyes	registrar	Verified original copy of voucher	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:53:12
92	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:53:34
93	7	Carlos Mendoza	accounting	Assessment drawn up — Quarterly, due ₱2,000	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:57:27
94	7	Carlos Mendoza	accounting	Payment received OR-26-00003 — ₱2,000 (Cash)	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:57:41
95	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-99002 — Jerwin azores orquiola	admission	info	2026-08-13 01:57:53
96	3	Ana Reyes	registrar	Enrolled temporarily — outstanding document still tracked	MMSC-2026-99002 — Jerwin azores orquiola	admission	warning	2026-08-13 01:58:49
97	3	Ana Reyes	registrar	Created section Grade 11 — ICT A	Sectioning · 2026-2027	sectioning	info	2026-08-13 06:36:18
98	3	Ana Reyes	registrar	1 learner(s) assigned to Grade 11 — ICT A	Sectioning · 2026-2027	sectioning	info	2026-08-13 06:36:25
99	3	Ana Reyes	registrar	orquiola, Jerwin azores removed from Grade 11 — ICT A	Sectioning · 2026-2027	sectioning	info	2026-08-13 06:37:13
100	3	Ana Reyes	registrar	1 learner(s) assigned to Grade 11 — ICT A	Sectioning · 2026-2027	sectioning	info	2026-08-13 06:45:17
101	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-13 06:45:20
102	3	Ana Reyes	registrar	SF10 status changed: SF10 Available → SF10 Requested	2026-00001 — ybanez, Jeneva	student-record	info	2026-08-13 07:19:30
103	3	Ana Reyes	registrar	SF10 status changed: SF10 Requested → SF10 Not On File	2026-00001 — ybanez, Jeneva	student-record	info	2026-08-13 07:19:35
104	3	Ana Reyes	registrar	SF10 status changed: SF10 Not On File → SF10 Available	2026-00001 — ybanez, Jeneva	student-record	info	2026-08-13 07:19:41
105	3	Ana Reyes	registrar	Student status changed: Active → Dropped / NLPA	2026-00001 — ybanez, Jeneva	student-record	warning	2026-08-13 07:19:46
106	3	Ana Reyes	registrar	SF10 status changed: SF10 Requested → SF10 Available	2026-00003 — orquiola, Jerwin azores	student-record	info	2026-08-13 08:00:00
107	3	Ana Reyes	registrar	SF10 status changed: SF10 Available → SF10 Not On File	2026-00003 — orquiola, Jerwin azores	student-record	info	2026-08-13 08:00:05
108	3	Ana Reyes	registrar	SF10 status changed: SF10 Not On File → SF10 Available	2026-00003 — orquiola, Jerwin azores	student-record	info	2026-08-13 08:00:24
109	3	Ana Reyes	registrar	Withdrawal filed — active → Withdrawn, effective Aug 14, 2026, reason: Family relocation, charge PHP 6,500 (Within 2nd week of classes) — clearance still owed from 5 office(s)	ZZVERIFY-WD-1 — Withdrawaltest, Verify	student-record	warning	2026-08-13 08:51:20
110	3	Ana Reyes	registrar	Withdrawal cancelled — Withdrawn → Active — Verification cleanup	ZZVERIFY-WD-1 — Withdrawaltest, Verify	student-record	warning	2026-08-13 08:51:25
111	3	Ana Reyes	registrar	SF10 status changed: SF10 Available → SF10 Not On File	2026-00001 — ybanez, Jeneva	student-record	info	2026-08-14 02:13:44
112	3	Ana Reyes	registrar	Verified all digital documents (4)	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 06:03:40
113	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:01:11
114	3	Ana Reyes	registrar	Verified original copy of psa	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:01:27
115	3	Ana Reyes	registrar	Verified original copy of photo	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:01:34
116	3	Ana Reyes	registrar	Verified original copy of sf9	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:01:39
117	3	Ana Reyes	registrar	Verified original copy of esc	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:01:47
118	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:02:00
119	7	Carlos Mendoza	accounting	Assessment drawn up — Quarterly, due ₱1,500	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:09:14
120	7	Carlos Mendoza	accounting	Assessment drawn up — Semestral, due ₱1,500	MMSC-2026-00003 — Jenny Joy azores Orquiola	admission	info	2026-08-14 07:09:53
121	3	Ana Reyes	registrar	Verified digital copy of psa	MMSC-2026-00003 — jenny joy azores orquiola	admission	info	2026-08-14 09:42:54
122	3	Ana Reyes	registrar	Verified digital copy of photo	MMSC-2026-00003 — jenny joy azores orquiola	admission	info	2026-08-14 09:43:00
123	3	Ana Reyes	registrar	Approved To Follow for sf9 (due 2026-08-31)	MMSC-2026-00003 — jenny joy azores orquiola	admission	info	2026-08-14 09:43:28
124	3	Ana Reyes	registrar	Verified digital copy of voucher	MMSC-2026-00003 — jenny joy azores orquiola	admission	info	2026-08-14 09:46:14
125	3	Ana Reyes	registrar	Verified Affidavit of Undertaking for sf9	MMSC-2026-00003 — jenny joy azores orquiola	admission	info	2026-08-14 09:46:17
126	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00003 — jenny joy azores orquiola	admission	info	2026-08-14 10:06:24
127	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00003 — jenny joy azores orquiola	admission	info	2026-08-14 10:33:22
128	3	Ana Reyes	registrar	Verified digital copy of psa	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 10:58:31
129	3	Ana Reyes	registrar	Approved To Follow for sf9 (due 2026-08-31)	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 10:58:54
130	3	Ana Reyes	registrar	Verified digital copy of photo	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 10:59:01
131	3	Ana Reyes	registrar	Verified digital copy of voucher	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 10:59:25
132	3	Ana Reyes	registrar	Verified Affidavit of Undertaking for sf9	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 11:01:15
133	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 11:01:36
134	3	Ana Reyes	registrar	Verified all digital documents (4)	MMSC-2026-00003 — Jenny Azores Orquiola	admission	info	2026-08-14 13:06:45
135	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00003 — Jenny Azores Orquiola	admission	info	2026-08-14 13:07:42
136	3	Ana Reyes	registrar	Verified all digital documents (3)	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 13:27:23
137	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 13:28:03
138	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00003 — Jenny Joy Azores Orquiola	admission	info	2026-08-14 13:29:18
139	3	Ana Reyes	registrar	Walk-in application submitted — moved directly to Awaiting Payment	MMSC-2026-00003 — Jellina Athena Cabural Murillo	admission	info	2026-08-14 14:28:41
140	7	Carlos Mendoza	accounting	Assessment drawn up — Annual (full payment), due ₱2,000	MMSC-2026-00003 — Jellina Athena Cabural Murillo	admission	info	2026-08-14 14:32:09
141	7	Carlos Mendoza	accounting	Assessment drawn up — Semestral, due ₱2,000	MMSC-2026-00003 — Jellina Athena Cabural Murillo	admission	info	2026-08-14 14:32:18
142	7	Carlos Mendoza	accounting	Payment received OR-26-00003 — ₱2,000 (Cash)	MMSC-2026-00003 — Jellina Athena Cabural Murillo	admission	info	2026-08-14 14:32:40
143	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00003 — Jellina Athena Cabural Murillo	admission	info	2026-08-14 14:32:53
144	3	Ana Reyes	registrar	Officially enrolled — student record created, portal access issued	MMSC-2026-00003 — Jellina Athena Cabural Murillo	admission	info	2026-08-14 14:41:59
145	3	Ana Reyes	registrar	Verified all digital documents (4)	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:30:47
146	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:32:55
147	3	Ana Reyes	registrar	Verified original copy of psa	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:36:32
148	3	Ana Reyes	registrar	Verified original copy of photo	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:36:43
149	3	Ana Reyes	registrar	Verified original copy of sf9	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:36:51
150	3	Ana Reyes	registrar	Verified original copy of voucher	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:37:11
151	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:37:30
152	7	Carlos Mendoza	accounting	Assessment drawn up — Quarterly, due ₱2,000	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:38:12
153	7	Carlos Mendoza	accounting	Payment received OR-26-00003 — ₱2,000 (Cash)	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:38:38
154	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:38:54
155	3	Ana Reyes	registrar	Officially enrolled — student record created, portal access issued	MMSC-2026-00003 — Mia jhoy Pabia	admission	info	2026-08-15 01:39:39
156	3	Ana Reyes	registrar	Verified all digital documents (4)	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:05:29
157	3	Ana Reyes	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:09:21
158	3	Ana Reyes	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:09:52
159	3	Ana Reyes	registrar	Verified original copy of psa	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:10:04
160	3	Ana Reyes	registrar	Verified digital copy of photo	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:10:25
161	3	Ana Reyes	registrar	Verified digital copy of photo	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:10:32
162	7	Carlos Mendoza	accounting	Assessment drawn up — Quarterly, due ₱2,000	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:10:54
163	7	Carlos Mendoza	accounting	Payment received OR-26-00003 — ₱2,000 (Cash)	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:11:06
164	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:11:55
165	3	Ana Reyes	registrar	Officially enrolled — student record created, portal access issued	MMSC-2026-00003 — Mia joy Pabia	admission	info	2026-08-15 02:13:22
166	27	Mia joy Pabia	student	Correction requested — Full Name / Spelling for Pabia, Mia joy	2026-00006	records	info	2026-08-15 02:24:11
167	3	Ana Reyes	registrar	Correction approved — Full Name / Spelling for jhoy, Pabia, Mia: Pabia, Mia joy → Pabia, Mia jhoy	2026-00006	records	warning	2026-08-15 02:46:56
168	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-15 03:33:28
169	2	Maria Dela Cruz	parent	Document requested — Certificate of Good Moral Character for Murillo, Jellina Athena Cabural (REQ-26-0001)	2026-00004	records	info	2026-08-15 15:21:17
170	2	Maria Dela Cruz	parent	Document requested — Certificate of Enrollment for Murillo, Jellina Athena Cabural (REQ-26-0002)	2026-00004	records	info	2026-08-15 15:21:40
171	2	Maria Dela Cruz	parent	Document requested — Certificate of Enrollment for Murillo, Jellina Athena Cabural (REQ-26-0003)	2026-00004	records	info	2026-08-15 15:25:08
172	2	Maria Dela Cruz	parent	Document requested — Certificate of Enrollment for Murillo, Jellina Athena Cabural (REQ-26-0004)	2026-00004	records	info	2026-08-15 15:35:26
173	2	Maria Dela Cruz	parent	Document request cancelled by the family — REQ-26-0002 (Certificate of Enrollment)	2026-00004	records	info	2026-08-15 15:35:56
174	3	Ana Reyes	registrar	Outbound record request sent — OUT-26-0001 to dnnhs for jhoy, Pabia, Mia	2026-00006	records	info	2026-08-15 15:43:11
175	3	Ana Reyes	registrar	Inbound record request logged — INB-26-0001 from Test Sending School for jhoy, Pabia, Mia	2026-00006	records	info	2026-08-15 16:02:25
176	3	Ana Reyes	registrar	Inbound record request logged — INB-26-0002 from Test Sending School for jhoy, Pabia, Mia	2026-00006	records	info	2026-08-15 16:03:36
177	3	Ana Reyes	registrar	Inbound record request logged — INB-26-0003 from Test Sending School for jhoy, Pabia, Mia	2026-00006	records	info	2026-08-15 16:05:37
178	3	Ana Reyes	registrar	Inbound record request logged — INB-26-0004 from Test Sending School for jhoy, Pabia, Mia	2026-00006	records	info	2026-08-15 16:07:18
179	6	Grace Lim	adviser	Report card submitted for review — Promoted, GA 96.25	2026-00003 — orquiola, Jerwin azores	adviser	info	2026-08-16 03:43:16
180	3	Ana Reyes	registrar	Section adviser changed for Grade 11 — ICT A: Unassigned → Grace Lim	Sectioning · 2026-2027	sectioning	warning	2026-08-16 04:01:58
181	3	Ana Reyes	registrar	Section adviser changed for Grade 7 — Rose: Unassigned → Jenny Alcantara	Sectioning · 2026-2027	sectioning	warning	2026-08-16 04:02:31
182	3	Ana Reyes	registrar	Section adviser changed for Grade 7 — Rose: Jenny Alcantara → Grace Lim	Sectioning · 2026-2027	sectioning	warning	2026-08-16 04:02:43
183	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-16 04:12:20
184	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-16 04:12:31
185	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-16 04:15:33
186	3	Ana Reyes	registrar	Created section Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-16 04:16:26
187	3	Ana Reyes	registrar	3 learner(s) assigned to Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-16 04:16:38
188	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-16 04:16:41
189	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-16 04:16:50
190	9	Ben Aquino	guidance	Guidance session logged — Intervention session	2026-00001 — ybanez, Jeneva	guidance	info	2026-08-16 07:51:17
191	9	Ben Aquino	guidance	Guidance clearance signed off	2026-00006 — jhoy, Pabia, Mia	guidance	info	2026-08-16 07:51:52
192	9	Ben Aquino	guidance	Guidance clearance signed off	2026-00004 — Murillo, Jellina Athena Cabural	guidance	info	2026-08-16 08:03:35
193	10	Nora Cruz	library	Library accessioned MMSC - 94234 — Noli me tangere	MMSC - 94234	library	info	2026-08-16 10:47:40
194	10	Nora Cruz	library	Library issued MMSC - 94234 (Noli me tangere) — due Aug 23, 2026	2026-00006 — jhoy, Pabia, Mia	library	info	2026-08-16 10:48:02
195	10	Nora Cruz	library	Library clearance signed off	2026-00004 — Murillo, Jellina Athena Cabural	library	info	2026-08-16 10:48:30
196	10	Nora Cruz	library	Library declared MMSC - 94234 lost — LA-26-0001 — assessed ₱1,500 to Accounting	2026-00006 — jhoy, Pabia, Mia	library	warning	2026-08-16 10:49:06
197	8	Liza Torres	canteen	Canteen posted CT-26-00001 — Meal / food charge ₱20 (Drinks), balance now ₱20	2026-00006 — jhoy, Pabia, Mia	canteen	info	2026-08-16 14:43:52
198	8	Liza Torres	canteen	Canteen escalated ₱20 to Accounting as CHG-26-00002	2026-00006 — jhoy, Pabia, Mia	canteen	warning	2026-08-16 14:44:32
199	8	Liza Torres	canteen	Canteen raised CA-26-0001 — Correction ₱50 for Accounting to decide	2026-00006 — jhoy, Pabia, Mia	canteen	warning	2026-08-16 14:44:57
200	8	Liza Torres	canteen	Canteen clearance signed off — balance ₱0	2026-00004 — Murillo, Jellina Athena Cabural	canteen	info	2026-08-16 14:46:01
203	11	Lorna Villanueva	school_head	School Head reminder sent to Accounting, Registrar, Canteen, Librarian, Class Adviser	2026-00006 — jhoy, Pabia, Mia	clearance	info	2026-08-17 01:26:25
204	3	Ana Reyes	registrar	Walk-in application submitted — moved directly to Awaiting Payment	MMSC-2026-00004 — Shaira Mae Redona	admission	info	2026-08-17 02:37:21
205	7	Carlos Mendoza	accounting	Assessment drawn up — Semestral, due ₱8,300	MMSC-2026-00004 — Shaira Mae Redona	admission	info	2026-08-17 02:39:52
206	7	Carlos Mendoza	accounting	Payment received OR-26-00004 — ₱8,300 (Cash)	MMSC-2026-00004 — Shaira Mae Redona	admission	info	2026-08-17 03:21:43
207	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00004 — Shaira Mae Redona	admission	info	2026-08-17 03:22:07
208	3	Ana Reyes	registrar	Officially enrolled — student record created, portal access issued	MMSC-2026-00004 — Shaira Mae Redona	admission	info	2026-08-17 06:02:20
209	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-17 06:03:43
210	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0001 · fixture-grade11.xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 08:25:50
211	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0002 · fixture-grade11.xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 08:27:03
212	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0001 · MMSC-SF1-Import-Template-2026-2027 (1).xls (30 rows)	New intake · SF1 School Register (Kinder – Grade 10)	records	info	2026-08-18 10:22:54
213	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0002 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (1 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:14:55
214	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0003 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (1 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:15:37
215	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0004 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (1 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:30:59
216	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0005 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (1 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:32:28
217	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0006 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:52:16
218	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0007 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:53:43
219	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0008 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:55:48
220	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0009 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 11:56:54
221	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0010 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 13:03:05
222	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0011 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 13:05:46
223	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0012 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 13:06:53
224	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0013 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 13:09:40
225	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0014 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 13:12:10
226	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0015 · reg-with-header.xlsx (2 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 13:23:25
227	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0001 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx (4 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-18 13:28:35
228	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0001 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00008 — Balaoro, Dinne Rhose Evengelista	records	info	2026-08-18 13:28:49
229	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0001 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00009 — Fernandez, John Paul Navarro	records	info	2026-08-18 13:28:51
230	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0001 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00010 — Flores, Ryan Aquino	records	info	2026-08-18 13:28:53
231	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0001 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00011 — Gonzales, Daniel Bautista	records	info	2026-08-18 13:28:55
232	3	Ana Reyes	registrar	Learner batch committed — IMP-2026-0001 · MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx: 4 imported, 0 updated, 0 skipped, 0 invalid	New intake · SF1-SHS School Register (Grades 11 – 12) · S.Y. 2026-2027	records	warning	2026-08-18 13:28:59
233	3	Ana Reyes	registrar	4 learner(s) assigned to Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-18 14:09:21
234	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-18 14:09:25
235	3	Ana Reyes	registrar	Created section Grade 9 — A (capacity 40, no adviser yet)	Sectioning · 2026-2027	sectioning	info	2026-08-18 14:11:03
236	3	Ana Reyes	registrar	1 learner(s) assigned to Grade 9 — A	Sectioning · 2026-2027	sectioning	info	2026-08-18 14:11:14
237	3	Ana Reyes	registrar	jhoy, Pabia, Mia removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-18 14:14:12
238	3	Ana Reyes	registrar	1 learner(s) assigned to Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-18 14:14:23
239	3	Ana Reyes	registrar	Withdrawal filed — active → Transferred Out, effective Aug 18, 2026, reason: Transfer to another school, charge PHP 17,500 (After the 2nd week of classes) — clearance still owed from 7 office(s)	2026-00009 — Fernandez, John Paul Navarro	student-record	warning	2026-08-18 14:19:50
240	1	Juan Dela Cruz	student	Document requested — Certificate of Enrollment for Murillo, Jellina Athena Cabural (REQ-26-0005)	2026-00004	records	info	2026-08-18 14:51:51
241	1	Juan Dela Cruz	student	Document requested — Certified Copy of SF9 (Report Card) for Murillo, Jellina Athena Cabural (REQ-26-0006)	2026-00004	records	info	2026-08-18 14:53:04
242	3	Ana Reyes	registrar	Document released — Certificate of Enrollment for Murillo, Jellina Athena Cabural (REQ-26-0005) to Student	2026-00004	records	info	2026-08-19 02:46:38
243	3	Ana Reyes	registrar	SF10 status changed: SF10 Not On File → SF10 Available	2026-00008 — Balaoro, Dinne Rhose Evengelista	student-record	info	2026-08-19 06:19:43
244	3	Ana Reyes	registrar	Family notified about document request REQ-26-0001	2026-00004	records	info	2026-08-19 06:32:04
245	3	Ana Reyes	registrar	Walk-in application submitted — moved directly to Awaiting Payment	MMSC-2026-00005 — Hans Gayon	admission	info	2026-08-19 07:20:31
246	3	Ana Reyes	registrar	Created section Grade 11 — STEM A (capacity 30, no adviser yet)	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:18:24
247	3	Ana Reyes	registrar	Created section Grade 11 — Verify A (capacity 30, no adviser yet)	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:21:59
248	3	Ana Reyes	registrar	Created section Grade 11 — Verify A (capacity 30, no adviser yet)	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:22:16
249	3	Ana Reyes	registrar	Fernandez, John Paul Navarro removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:33:01
250	3	Ana Reyes	registrar	Flores, Ryan Aquino removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:33:08
251	3	Ana Reyes	registrar	Gonzales, Daniel Bautista removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:33:25
252	3	Ana Reyes	registrar	Pabia, Mia jhoy removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:33:32
253	3	Ana Reyes	registrar	Balaoro, Dinne Rhose Evengelista removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:33:38
254	3	Ana Reyes	registrar	jhoy, Pabia, Mia removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:33:48
255	3	Ana Reyes	registrar	jhoy, Pabia, Mia removed from their section	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:33:54
256	3	Ana Reyes	registrar	Murillo, Jellina Athena Cabural removed from Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:34:00
257	3	Ana Reyes	registrar	Created section Grade 9 — Delete Probe (capacity 25, no adviser yet)	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:38:16
258	3	Ana Reyes	registrar	Deleted section Grade 9 — Delete Probe — 0 learner(s) returned to unassigned	Sectioning · 2026-2027	sectioning	warning	2026-08-20 00:38:27
259	3	Ana Reyes	registrar	Deleted section Grade 11 — A — 0 learner(s) returned to unassigned	Sectioning · 2026-2027	sectioning	warning	2026-08-20 00:49:19
260	3	Ana Reyes	registrar	orquiola, Jerwin azores removed from Grade 11 — ICT A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:49:40
261	3	Ana Reyes	registrar	Deleted section Grade 11 — ICT A — 0 learner(s) returned to unassigned	Sectioning · 2026-2027	sectioning	warning	2026-08-20 00:50:04
262	3	Ana Reyes	registrar	ybanez, Jeneva removed from Grade 7 — Rose	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:50:21
263	3	Ana Reyes	registrar	Deleted section Grade 7 — Rose — 0 learner(s) returned to unassigned	Sectioning · 2026-2027	sectioning	warning	2026-08-20 00:50:27
264	3	Ana Reyes	registrar	Redona, Shaira Mae removed from Grade 9 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:50:38
265	3	Ana Reyes	registrar	Deleted section Grade 9 — A — 0 learner(s) returned to unassigned	Sectioning · 2026-2027	sectioning	warning	2026-08-20 00:50:56
266	3	Ana Reyes	registrar	Created section Grade 11 — A (capacity 30, adviser Grace Lim)	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:52:11
267	3	Ana Reyes	registrar	7 learner(s) assigned to Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:52:21
268	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:52:25
269	3	Ana Reyes	registrar	Created section Grade 11 — A (capacity 30, adviser Grace Lim)	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:52:58
270	3	Ana Reyes	registrar	1 learner(s) assigned to Grade 11 — A	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:53:09
271	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-20 00:53:12
272	6	Grace Lim	adviser	Imported 20 final grade(s) for 4 learner(s) — Grade 11 — A, Term 2	Grade 11 — A	adviser	info	2026-08-20 05:05:47
273	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0002 · MMSC-Learner-Import-K10 (1).csv (3 rows)	New intake · SF1 School Register (Kinder – Grade 10)	records	info	2026-08-20 05:59:33
274	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0003 · MMSC-SF1-SHS-Import-Template-2026-2027 (2).xlsx (1 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-20 06:29:11
275	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0004 · MMSC-SF1-SHS-Import-Template-2026-2027 (2).xlsx (1 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-20 06:29:59
276	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0005 · MMSC-SF1-SHS-Import-Template-2026-2027 (2).xlsx (1 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-20 06:31:55
277	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0005 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00012 — Tiozon, Samantha	records	info	2026-08-20 06:32:03
278	3	Ana Reyes	registrar	Learner batch committed — IMP-2026-0005 · MMSC-SF1-SHS-Import-Template-2026-2027 (2).xlsx: 1 imported, 0 updated, 0 skipped, 0 invalid	New intake · SF1-SHS School Register (Grades 11 – 12) · S.Y. 2026-2027	records	warning	2026-08-20 06:32:05
279	3	Ana Reyes	registrar	EOSY status recorded: not recorded → Promoted	2026-00009 — Fernandez, John Paul Navarro	student-record	info	2026-08-20 07:02:56
280	3	Ana Reyes	registrar	Student status changed: Transferred Out → Active	2026-00009 — Fernandez, John Paul Navarro	student-record	info	2026-08-20 07:03:44
281	3	Ana Reyes	registrar	Outbound record request sent — OUT-26-0002 to St. Jerome Academy for Fernandez, John Paul Navarro	2026-00009	records	info	2026-08-20 10:29:22
282	3	Ana Reyes	registrar	Outbound record request sent — OUT-26-0002 to St. Jerome Academy for Fernandez, John Paul Navarro	2026-00009	records	info	2026-08-20 10:55:44
287	3	Ana Reyes	registrar	Document verified — PSA Birth Certificate	2026-00008 — Balaoro, Dinne Rhose Evengelista	student-record	info	2026-08-20 12:25:45
288	3	Ana Reyes	registrar	Document verified — 2x2 Recent ID Picture	2026-00008 — Balaoro, Dinne Rhose Evengelista	student-record	info	2026-08-20 12:25:51
289	3	Ana Reyes	registrar	Document verified — SF9 / Report Card	2026-00008 — Balaoro, Dinne Rhose Evengelista	student-record	info	2026-08-20 12:26:05
290	3	Ana Reyes	registrar	Converted to Officially Enrolled — Temporarily Enrolled → Officially Enrolled, all outstanding documents received and verified	2026-00008 — Balaoro, Dinne Rhose Evengelista	enrollment	info	2026-08-20 12:26:14
298	7	Carlos Mendoza	accounting	Assessment opened as draft for 2026-2027	2026-00008 — Balaoro, Dinne Rhose Evengelista	accounting	info	2026-08-20 13:48:01
299	7	Carlos Mendoza	accounting	Assessment issued — ₱14,500 for 2026-2027 on the Semestral plan	2026-00008 — Balaoro, Dinne Rhose Evengelista	accounting	info	2026-08-20 13:48:28
300	7	Carlos Mendoza	accounting	Assessment opened as draft for 2026-2027	2026-00009 — Fernandez, John Paul Navarro	accounting	info	2026-08-20 13:48:55
301	7	Carlos Mendoza	accounting	Assessment issued — ₱19,500 for 2026-2027 on the Annual (full payment) plan	2026-00009 — Fernandez, John Paul Navarro	accounting	info	2026-08-20 13:49:16
302	7	Carlos Mendoza	accounting	Assessment opened as draft for 2026-2027	2026-00010 — Flores, Ryan Aquino	accounting	info	2026-08-20 13:50:03
303	7	Carlos Mendoza	accounting	Assessment issued — ₱19,500 for 2026-2027 on the Quarterly plan	2026-00010 — Flores, Ryan Aquino	accounting	info	2026-08-20 13:51:28
304	7	Carlos Mendoza	accounting	Payment received — ₱17,500 (OR-26-00005) via Cash	2026-00009 — Fernandez, John Paul Navarro	accounting	info	2026-08-20 14:02:45
305	7	Carlos Mendoza	accounting	Accounting waived CHG-26-00001 (₱1,500 outstanding) on the authority of School Head — dhad ashd ahsd d ad asd	CHG-26-00001	accounting	warning	2026-08-20 14:18:18
306	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0006 · MMSC-SF1-Import-Template-Grade-7-2026-2027.xls (20 rows)	New intake · SF1 School Register (Kinder – Grade 10)	records	info	2026-08-20 14:41:01
307	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00013 — Aquino, Juan Pedro Santos	records	info	2026-08-20 14:41:10
308	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00014 — Bautista, Mark Anthony Cruz	records	info	2026-08-20 14:41:13
309	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00015 — Cruz, Gabriel Mateo Dela Rosa	records	info	2026-08-20 14:41:15
310	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00016 — Dela Cruz, Christian James Gonzales	records	info	2026-08-20 14:41:17
311	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00017 — Garcia, Angelo Rafael Mendoza	records	info	2026-08-20 14:41:19
312	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00018 — Gonzales, Ethan Kyle Reyes	records	info	2026-08-20 14:41:21
313	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00019 — Mercado, Joshua Miguel Torres	records	info	2026-08-20 14:41:23
314	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00020 — Ramos, Nathaniel David Flores	records	info	2026-08-20 14:41:25
315	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00021 — Santos, Paolo Luis Fernandez	records	info	2026-08-20 14:41:27
316	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00022 — Villanueva, Daniel Joseph Diaz	records	info	2026-08-20 14:41:29
317	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00023 — Abad, Sofia Isabel Castelo	records	info	2026-08-20 14:41:31
318	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00024 — Castillo, Bea Patricia Morales	records	info	2026-08-20 14:41:33
319	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00025 — De Leon, Andrea Nicole Santos	records	info	2026-08-20 14:41:35
320	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00026 — Flores, Samantha Chloe Dizon	records	info	2026-08-20 14:41:37
321	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00027 — Mendoza, Alyssa Marie Roxas	records	info	2026-08-20 14:41:39
322	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00028 — Navarro, Camille Grace Soriano	records	info	2026-08-20 14:41:41
323	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00029 — Reyes, Katrina Jane Miranda	records	info	2026-08-20 14:41:43
324	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00030 — Salcedo, Erika Mae Villanueva	records	info	2026-08-20 14:41:45
325	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00031 — Torres, Maria Althea Bonifacio	records	info	2026-08-20 14:41:47
326	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0006 (New intake, SF1 School Register (Kinder – Grade 10))	2026-00032 — Valenzuela, Chloe Abigail Cruz	records	info	2026-08-20 14:41:49
327	3	Ana Reyes	registrar	Learner batch committed — IMP-2026-0006 · MMSC-SF1-Import-Template-Grade-7-2026-2027.xls: 20 imported, 0 updated, 0 skipped, 0 invalid	New intake · SF1 School Register (Kinder – Grade 10) · S.Y. 2026-2027	records	warning	2026-08-20 14:41:51
328	3	Ana Reyes	registrar	Created section Grade 7 — Zinnia (capacity 30, adviser Grace Lim)	Sectioning · 2026-2027	sectioning	info	2026-08-20 14:43:08
329	3	Ana Reyes	registrar	1 learner(s) assigned to Grade 11 — A STEM	Sectioning · 2026-2027	sectioning	info	2026-08-20 14:43:21
330	3	Ana Reyes	registrar	21 learner(s) assigned to Grade 7 — Zinnia	Sectioning · 2026-2027	sectioning	info	2026-08-20 14:43:34
331	3	Ana Reyes	registrar	Auto-balanced sections — 0 learner(s) moved	Sectioning · 2026-2027	sectioning	info	2026-08-20 14:43:38
332	3	Ana Reyes	registrar	orquiola, Jerwin azores removed from Grade 11 — A ICT	Sectioning · 2026-2027	sectioning	info	2026-08-20 14:44:20
333	3	Ana Reyes	registrar	Deleted section Grade 11 — A ICT — 0 learner(s) returned to unassigned	Sectioning · 2026-2027	sectioning	warning	2026-08-20 14:45:45
334	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0007 · MMSC-SF1-SHS-Import-Template-Grade-11-A-2026-2027.xlsx (20 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-20 15:27:22
335	3	Ana Reyes	registrar	Learner batch uploaded for validation — IMP-2026-0008 · MMSC-SF1-SHS-Import-Template-Grade-11-A-2026-2027.xlsx (20 rows)	New intake · SF1-SHS School Register (Grades 11 – 12)	records	info	2026-08-20 15:29:54
336	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00033 — Abad, Juan Pedro Jr. Santos	records	info	2026-08-20 15:30:07
337	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00034 — Bautista, Mark Anthony III Cruz	records	info	2026-08-20 15:30:09
338	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00035 — Cruz, Gabriel Mateo Dela Rosa	records	info	2026-08-20 15:30:11
339	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00036 — Dela Cruz, Christian James Gonzales	records	info	2026-08-20 15:30:13
340	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00037 — Garcia, Angelo Rafael Jr. Mendoza	records	info	2026-08-20 15:30:15
341	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00038 — Gonzales, Ethan Kyle Reyes	records	info	2026-08-20 15:30:17
342	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00039 — Mercado, Joshua Miguel Torres	records	info	2026-08-20 15:30:19
343	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00040 — Ramos, Nathaniel David Flores	records	info	2026-08-20 15:30:22
344	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00041 — Santos, Paolo Luis Fernandez	records	info	2026-08-20 15:30:24
345	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00042 — Villanueva, Daniel Joseph Diaz	records	info	2026-08-20 15:30:27
346	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00043 — Aquino, Sofia Isabel Castelo	records	info	2026-08-20 15:30:28
347	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00044 — Castillo, Bea Patricia Morales	records	info	2026-08-20 15:30:30
348	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00045 — De Leon, Andrea Nicole Santos	records	info	2026-08-20 15:30:33
349	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00046 — Flores, Samantha Chloe Dizon	records	info	2026-08-20 15:30:35
350	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00047 — Mendoza, Alyssa Marie Roxas	records	info	2026-08-20 15:30:37
351	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00048 — Navarro, Camille Grace Soriano	records	info	2026-08-20 15:30:39
352	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00049 — Reyes, Katrina Jane Miranda	records	info	2026-08-20 15:30:41
353	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00050 — Salcedo, Erika Mae Villanueva	records	info	2026-08-20 15:30:43
354	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00051 — Torres, Maria Althea Bonifacio	records	info	2026-08-20 15:30:46
355	3	Ana Reyes	registrar	Learner imported by batch import IMP-2026-0008 (New intake, SF1-SHS School Register (Grades 11 – 12))	2026-00052 — Valenzuela, Chloe Abigail Cruz	records	info	2026-08-20 15:30:48
356	3	Ana Reyes	registrar	Learner batch committed — IMP-2026-0008 · MMSC-SF1-SHS-Import-Template-Grade-11-A-2026-2027.xlsx: 20 imported, 0 updated, 0 skipped, 0 invalid	New intake · SF1-SHS School Register (Grades 11 – 12) · S.Y. 2026-2027	records	warning	2026-08-20 15:30:53
357	3	Ana Reyes	registrar	Sectioning finalized for 2026-2027 — 2 section(s) published to Teacher, Student and Parent portals	Sectioning · 2026-2027	sectioning	info	2026-08-20 15:32:48
359	6	Grace Lim	adviser	Final grades submitted for review (Term 1) — Promoted, GA 91.20	2026-00033 — Abad, Juan Pedro Jr. Santos	adviser	info	2026-08-20 16:04:05
361	6	Grace Lim	adviser	Term result recorded — Term 1: 92	2026-00043 — Aquino, Sofia Isabel Castelo	adviser	info	2026-08-20 17:25:38
459	7	Carlos Mendoza	accounting	Cashier drawer opened with a float of ₱0	Accounting — Daily Collection	accounting	info	2026-08-24 16:42:49
460	7	Carlos Mendoza	accounting	Cashier drawer closed — expected ₱0, counted ₱0, variance ₱0	Accounting — Daily Collection	accounting	info	2026-08-24 16:44:08
461	7	Carlos Mendoza	accounting	Daily collection report submitted for Aug 24, 2026	Accounting — Daily Collection	accounting	info	2026-08-24 16:44:27
462	7	Carlos Mendoza	accounting	Assessment drawn up — Annual (full payment), due ₱6,900	MMSC-2026-00005 — Hans Gayon	admission	info	2026-08-24 16:45:46
463	7	Carlos Mendoza	accounting	Payment received OR-26-00006 — ₱6,900 (Cash)	MMSC-2026-00005 — Hans Gayon	admission	info	2026-08-24 16:46:03
368	3	Ana Reyes	registrar	School year 2027-2028 created (Planning)	Settings — School Year	settings	info	2026-08-22 03:25:01
369	3	Ana Reyes	registrar	School year 2027-2028 calendar updated — starts on, ends on, term 1 ends on, term 2 ends on	Settings — School Year	settings	info	2026-08-22 03:25:12
370	3	Ana Reyes	registrar	Re-enrollment set to 2027-09-01 – 2027-10-31 for 2027-2028	Settings — Enrollment Periods	settings	info	2026-08-22 03:25:21
371	3	Ana Reyes	registrar	Missing document reminders notifications turned off	Settings — Notifications	settings	warning	2026-08-22 03:25:29
372	3	Ana Reyes	registrar	Certificate of Good Moral Character — Grade 7 · All applicants: Required	Settings — Requirements	settings	info	2026-08-22 03:26:03
373	3	Ana Reyes	registrar	Document flagged for resubmission notifications turned off	Settings — Notifications	settings	warning	2026-08-22 03:40:03
374	3	Ana Reyes	registrar	Document flagged for resubmission notifications turned on	Settings — Notifications	settings	info	2026-08-22 03:40:10
375	3	Ana Reyes	registrar	PSA Birth Certificate — All grades · All applicants: Required	Settings — Requirements	settings	info	2026-08-22 03:42:46
376	3	Ana Reyes	registrar	2x2 Recent ID Picture — All grades · All applicants: Required	Settings — Requirements	settings	info	2026-08-22 03:43:01
377	3	Ana Reyes	registrar	SF9 / Report Card — All grades · All applicants: Required	Settings — Requirements	settings	info	2026-08-22 03:43:24
378	3	Ana Reyes	registrar	SHS Voucher / QVA Certificate — Grade 11 · All applicants: Required	Settings — Requirements	settings	info	2026-08-22 03:45:01
379	4	Ramon Santos	admin	1 permission level(s) changed — registrar · audit_logs → full	Admin — Roles & Permissions	permission	warning	2026-08-22 05:33:07
380	4	Ramon Santos	admin	School profile updated — name, deped school id, region, division, district, curriculum, registrar name, principal name	Admin — School Information	settings	warning	2026-08-22 05:33:12
381	4	Ramon Santos	admin	Grade 7: offered, max section 38	Admin — Academic Structure	settings	info	2026-08-22 05:33:20
382	4	Ramon Santos	admin	Tuition — Grade 7 set to PHP 33,500.00 for 2026-2027	Admin — Fee Configuration	settings	warning	2026-08-22 05:33:24
383	4	Ramon Santos	admin	Invitation re-sent (email could not be delivered — credential shown to the administrator)	Jeneva Mother · orquiola.jennyjoy.kld@gmail.com	account	warning	2026-08-22 05:45:35
384	4	Ramon Santos	admin	Account active → locked	Shiara father · parent	account	warning	2026-08-22 05:45:58
385	4	Ramon Santos	admin	Account locked → active	Shiara father · parent	account	info	2026-08-22 05:46:07
386	4	Ramon Santos	admin	1 permission level(s) changed — admin · student_records → full	Admin — Roles & Permissions	permission	warning	2026-08-22 05:52:17
387	4	Ramon Santos	admin	1 permission level(s) changed — admin · student_records → view	Admin — Roles & Permissions	permission	warning	2026-08-22 05:53:52
388	4	Ramon Santos	admin	Account active → locked	Ana Reyes · Registrar	account	warning	2026-08-22 06:16:34
389	4	Ramon Santos	admin	Password reset by an administrator	Ana Reyes · registrar@mmsc.edu.ph	account	warning	2026-08-22 06:16:39
390	4	Ramon Santos	admin	Password reset by an administrator	Ana Reyes · registrar@mmsc.edu.ph	account	warning	2026-08-22 06:29:41
391	4	Ramon Santos	admin	Account locked → suspended	Jenny Alcantara · Teacher	account	warning	2026-08-22 06:32:45
392	4	Ramon Santos	admin	Account locked → active	Ana Reyes · Registrar	account	info	2026-08-22 06:32:55
393	4	Ramon Santos	admin	Staff account created — Lead Registrar, Office of the President	Jenny Ny Orquiola · orquiolajennyjoy@gmail.com	account	warning	2026-08-22 06:37:41
394	4	Ramon Santos	admin	Invitation re-sent (email could not be delivered — credential shown to the administrator)	Jenny Ny Orquiola · orquiolajennyjoy@gmail.com	account	warning	2026-08-22 06:40:50
395	4	Ramon Santos	admin	Account pending activation → suspended	Jenny Ny Orquiola · Lead Registrar	account	warning	2026-08-22 06:48:09
396	4	Ramon Santos	admin	Account suspended → active	Jenny Ny Orquiola · Lead Registrar	account	info	2026-08-22 06:48:16
397	4	Ramon Santos	admin	Invitation re-sent	Jenny Ny Orquiola · orquiolajennyjoy@gmail.com	account	warning	2026-08-22 06:48:29
398	30	Jenny Ny Orquiola	registrar	Report card accepted (Term 1) — Promoted, GA 91.20, With Honors	2026-00033 — Abad, Juan Pedro Jr. Santos	records	warning	2026-08-22 06:55:59
399	30	Jenny Ny Orquiola	registrar	Report card published to the family portals	2026-00033 — Abad, Juan Pedro Jr. Santos	records	info	2026-08-22 06:56:24
400	\N	System	\N	Account locked after 3 consecutive failed sign-ins (threshold 3)	Nora Cruz · library@mmsc.edu.ph	security	warning	2026-08-22 12:59:53
404	30	Jenny Ny Orquiola	registrar	School year 2026-2027 calendar updated — starts on	Settings — School Year	settings	info	2026-08-22 14:58:39
405	30	Jenny Ny Orquiola	registrar	School year 2026-2027 calendar updated — ends on, term 1 ends on, term 2 ends on, eosy starts on, eosy ends on	Settings — School Year	settings	info	2026-08-22 15:01:09
406	30	Jenny Ny Orquiola	registrar	Re-enrollment set to 2026-08-22 – 2026-08-29 for 2026-2027	Settings — Enrollment Periods	settings	info	2026-08-22 15:02:13
407	30	Jenny Ny Orquiola	registrar	Regular Enrollment set to 2026-08-22 – 2027-07-22 for 2026-2027	Settings — Enrollment Periods	settings	info	2026-08-22 15:02:53
412	30	Jenny Ny Orquiola	registrar	Two-factor authentication enrolled	Jenny Ny Orquiola · orquiolajennyjoy@gmail.com	security	info	2026-08-23 04:03:02
413	1	Juan Dela Cruz	student	Two-factor authentication enrolled	Juan Dela Cruz · student@mmsc.edu.ph	security	info	2026-08-23 06:02:20
414	1	Juan Dela Cruz	student	Two-factor authentication enrolled	Juan Dela Cruz · student@mmsc.edu.ph	security	info	2026-08-23 06:02:21
415	3	Ana Reyes	registrar	Composed announcement: Enrollment for S.Y. 2026-2027 opens Monday	Enrollment for S.Y. 2026-2027 opens Monday	admission	info	2026-08-23 11:36:49
416	3	Ana Reyes	registrar	Added school calendar entry: Senior High Term 1 Examinations (October 12 – 16)	Senior High Term 1 Examinations	admission	info	2026-08-23 11:36:55
417	3	Ana Reyes	registrar	Unpublished announcement: Enrollment for S.Y. 2026-2027 opens Monday	Enrollment for S.Y. 2026-2027 opens Monday	admission	warning	2026-08-23 11:45:42
418	3	Ana Reyes	registrar	Published announcement: Enrollment for S.Y. 2026-2027 opens Monday	Enrollment for S.Y. 2026-2027 opens Monday	admission	info	2026-08-23 11:45:48
419	30	Jenny Ny Orquiola	registrar	Composed announcement: We are excited to announce that Enrollment for My Messiah School of Cavite is now open!	We are excited to announce that Enrollment for My Messiah School of Cavite is now open!	admission	info	2026-08-23 12:02:44
420	30	Jenny Ny Orquiola	registrar	Composed announcement: Holiday Notice	Holiday Notice	admission	info	2026-08-23 12:03:45
421	30	Jenny Ny Orquiola	registrar	Added school calendar entry: Enrollment week (August 23 – 26)	Enrollment week	admission	info	2026-08-23 12:05:07
422	30	Jenny Ny Orquiola	registrar	Added school calendar entry: Math Olympiad (April 23)	Math Olympiad	admission	info	2026-08-23 12:06:17
423	30	Jenny Ny Orquiola	registrar	Added school calendar entry: Sports Festival (September 23)	Sports Festival	admission	info	2026-08-23 12:06:51
424	30	Jenny Ny Orquiola	registrar	Added school calendar entry: Midyear Faculty Assembly (August 1)	Midyear Faculty Assembly	admission	info	2026-08-23 12:07:25
425	30	Jenny Ny Orquiola	registrar	Downloaded the official school calendar — 2026-2027	2026-2027	admission	info	2026-08-23 12:07:35
426	11	Lorna Villanueva	school_head	School Head reminder sent to Accounting, Registrar, Canteen, Guidance, Librarian, Class Adviser	2026-00033 — Abad, Juan Pedro Jr. Santos	clearance	info	2026-08-23 12:11:42
427	30	Jenny Ny Orquiola	registrar	Verified all digital documents (4)	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:28:03
428	30	Jenny Ny Orquiola	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:28:53
429	30	Jenny Ny Orquiola	registrar	Verified original copy of psa	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:30:30
430	30	Jenny Ny Orquiola	registrar	Verified original copy of photo	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:30:36
431	30	Jenny Ny Orquiola	registrar	Verified original copy of sf9	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:30:44
432	30	Jenny Ny Orquiola	registrar	Verified original copy of voucher	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:30:52
433	30	Jenny Ny Orquiola	registrar	Confirmed onsite verification — released to Accounting	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:31:09
434	7	Carlos Mendoza	accounting	Assessment drawn up — Quarterly, due ₱2,000	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:33:30
435	7	Carlos Mendoza	accounting	Payment received OR-26-00005 — ₱2,000 (Cash)	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:33:45
436	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:34:02
437	30	Jenny Ny Orquiola	registrar	Officially enrolled — student record created, portal access issued	MMSC-2026-00006 — Jenny Joy Azores Orquiola	admission	info	2026-08-23 13:37:04
438	36	Jenny Joy Azores Orquiola	student	Document requested — Certificate of Good Moral Character for Orquiola, Jenny Joy Azores (REQ-26-0007)	2026-00053	records	info	2026-08-23 13:43:43
439	9	Ben Aquino	guidance	Guidance clearance signed off	2026-00053 — Orquiola, Jenny Joy Azores	guidance	info	2026-08-23 13:55:35
440	30	Jenny Ny Orquiola	registrar	Family notified about document request REQ-26-0007	2026-00053	records	info	2026-08-23 14:00:08
441	36	Jenny Joy Azores Orquiola	student	Password changed	Jenny Joy Azores Orquiola · orquiolajennyjoya@mmsc.edu.ph	settings	warning	2026-08-23 14:04:05
442	5	Sys Admin	super_admin	Security incident logged — SI-26-0001 (Unusual data export, Warning)	Super Admin — Security Incidents	security	info	2026-08-24 00:53:12
443	5	Sys Admin	super_admin	Security policy updated — failed login threshold, session timeout minutes, password min length, password requires upper, password requires number	Super Admin — Security Policy	security	warning	2026-08-24 02:09:04
444	\N	System	\N	Account locked after 5 consecutive failed sign-ins (threshold 5)	Jenny Ny Orquiola · orquiolajennyjoy@gmail.com	security	warning	2026-08-24 02:10:35
445	4	Ramon Santos	admin	Account locked → active	Jenny Ny Orquiola · Lead Registrar	account	info	2026-08-24 02:15:37
446	\N	System	\N	Account locked after 6 consecutive failed sign-ins (threshold 5)	Jenny Ny Orquiola · orquiolajennyjoy@gmail.com	security	warning	2026-08-24 14:57:12
447	5	Sys Admin	super_admin	Account locked → active	Jenny Ny Orquiola · Lead Registrar	account	info	2026-08-24 14:58:06
448	30	Jenny Ny Orquiola	registrar	Student status changed: Active → Withdrawn	2026-00033 — Abad, Juan Pedro Jr. Santos	student-record	warning	2026-08-24 15:11:06
449	30	Jenny Ny Orquiola	registrar	Student status changed: Withdrawn → Suspended	2026-00033 — Abad, Juan Pedro Jr. Santos	student-record	warning	2026-08-24 15:11:17
450	30	Jenny Ny Orquiola	registrar	Student status changed: Suspended → Dropped / NLPA	2026-00033 — Abad, Juan Pedro Jr. Santos	student-record	warning	2026-08-24 15:11:27
451	30	Jenny Ny Orquiola	registrar	Student status changed: Dropped / NLPA → Active	2026-00033 — Abad, Juan Pedro Jr. Santos	student-record	info	2026-08-24 15:11:35
452	30	Jenny Ny Orquiola	registrar	Verified all digital documents (3)	MMSC-2026-00007 — Chloe Julia Fornal	admission	info	2026-08-24 15:29:01
453	30	Jenny Ny Orquiola	registrar	Approved digital screening — onsite verification scheduled	MMSC-2026-00007 — Chloe Julia Fornal	admission	info	2026-08-24 15:29:29
454	6	Grace Lim	adviser	Term result recorded — Term 1: 98	2026-00008 — Balaoro, Dinne Rhose Evengelista	adviser	info	2026-08-24 16:33:49
455	6	Grace Lim	adviser	Imported 25 term result(s) — Grade 11 — A STEM, Term 1	Grade 11 — A STEM	adviser	info	2026-08-24 16:38:59
456	6	Grace Lim	adviser	Term result recorded — Term 1: 96.99	2026-00004 — Murillo, Jellina Athena Cabural	adviser	info	2026-08-24 16:39:23
457	6	Grace Lim	adviser	Final grades submitted for review (Term 1) — Promoted, GA 90.00	2026-00043 — Aquino, Sofia Isabel Castelo	adviser	info	2026-08-24 16:39:51
458	7	Carlos Mendoza	accounting	Payment received — ₱19,500 (OR-26-00006) via Cash	2026-00008 — Balaoro, Dinne Rhose Evengelista	accounting	info	2026-08-24 16:42:23
464	7	Carlos Mendoza	accounting	Payment cleared — released to the Registrar for final processing	MMSC-2026-00005 — Hans Gayon	admission	info	2026-08-24 16:46:20
465	7	Carlos Mendoza	accounting	Financial clearance signed — no outstanding balance	2026-00033 — Abad, Juan Pedro Jr. Santos	clearance	info	2026-08-24 16:55:35
\.


--
-- Data for Name: cache; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."cache" ("key", "value", "expiration") FROM stdin;
laravel-cache-smoke	s:2:"ok";	1785635870
\.


--
-- Data for Name: cache_locks; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."cache_locks" ("key", "owner", "expiration") FROM stdin;
\.


--
-- Data for Name: canteen_accounts; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."canteen_accounts" ("id", "student_id", "academic_year", "type", "status", "credit_limit", "notes", "created_at", "updated_at") FROM stdin;
1	13	2026-2027	charge	active	\N	\N	2026-08-16 14:43:50	2026-08-16 14:43:50
\.


--
-- Data for Name: canteen_transactions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."canteen_transactions" ("id", "ticket_no", "canteen_account_id", "student_id", "academic_year", "kind", "particular", "amount", "payment_mode", "posted_by", "transacted_at", "accounting_charge_id", "accounting_reference", "voided_at", "voided_by", "void_reason", "created_at", "updated_at") FROM stdin;
1	CT-26-00001	1	13	2026-2027	charge	Drinks	20	\N	8	2026-08-16 14:43:50	\N	\N	\N	\N	\N	2026-08-16 14:43:50	2026-08-16 14:43:50
2	CT-26-00002	1	13	2026-2027	adjustment	Correction approved by Accounting — CA-26-0001	50	\N	7	2026-08-16 15:02:41	\N	\N	\N	\N	\N	2026-08-16 15:02:41	2026-08-16 15:02:41
3	CT-26-00003	1	13	2026-2027	payment	Settled through Accounting — CHG-26-00002 (paid)	20	\N	7	2026-08-16 15:03:25	2	CHG-26-00002	\N	\N	\N	2026-08-16 15:03:25	2026-08-16 15:03:25
\.


--
-- Data for Name: canteen_adjustment_requests; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."canteen_adjustment_requests" ("id", "reference", "canteen_account_id", "student_id", "canteen_transaction_id", "academic_year", "kind", "amount", "reason", "requested_by", "status", "decided_by", "decided_at", "decision_note", "authority", "authority_reference", "created_at", "updated_at") FROM stdin;
1	CA-26-0001	1	13	\N	2026-2027	correction	50	Incorrect amount encoded	8	approved	7	2026-08-16 15:02:41	\N	\N	\N	2026-08-16 14:44:55	2026-08-16 15:02:41
\.


--
-- Data for Name: capabilities; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."capabilities" ("id", "key", "label", "description", "sort_order", "created_at", "updated_at") FROM stdin;
11	student_records	Student records	The learner master list, the record drawer, and edits to it.	1	2026-08-22 05:20:39	2026-08-22 05:20:39
12	admission	Admission review	The application pipeline, from screening through to enrollment.	2	2026-08-22 05:20:41	2026-08-22 05:20:41
13	documents	Documents and records transfer	Requirement checklists, document requests, and school-to-school transfers.	3	2026-08-22 05:20:44	2026-08-22 05:20:44
14	grades	Grades	Recording a term result. Admin is deliberately none — a mark is an academic judgement, and a correction goes Adviser → Registrar.	4	2026-08-22 05:20:46	2026-08-22 05:20:46
15	promotion	Promotion decisions	Submitting and approving what a learner achieved at the end of a cycle.	5	2026-08-22 05:20:49	2026-08-22 05:20:49
16	accounting	Assessments and payments	Drawing an assessment, taking a payment, issuing a receipt.	6	2026-08-22 05:20:51	2026-08-22 05:20:51
17	clearance	Clearance sign-off	Each office signs its own row. The Registrar consolidates; the School Head signs last.	7	2026-08-22 05:20:53	2026-08-22 05:20:53
18	eosy_rollover	Year-end rollover	Closing the year and creating next year's candidacies. The Registrar's screen — Admin does not run it.	8	2026-08-22 05:20:56	2026-08-22 05:20:56
19	user_accounts	User accounts	Creating staff accounts, and locking, suspending or re-inviting any account.	9	2026-08-22 05:20:58	2026-08-22 05:20:58
20	system_settings	System configuration	School identity, academic structure, fee rates, and the operating calendar.	10	2026-08-22 05:21:01	2026-08-22 05:21:01
21	audit_logs	Audit log	The append-only record of who did what. Every office can see its own actions.	11	2026-08-22 05:21:03	2026-08-22 05:21:03
\.


--
-- Data for Name: cashier_drawer_sessions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."cashier_drawer_sessions" ("id", "user_id", "business_date", "opening_float", "opened_at", "status", "counted_cash", "closed_at", "closing_notes", "submitted_at", "reviewed_by", "reviewed_at", "review_notes", "created_at", "updated_at") FROM stdin;
1	7	2026-08-24	0	2026-08-24 16:42:49	submitted	0	2026-08-24 16:44:08	\N	2026-08-24 16:44:27	\N	\N	\N	2026-08-24 16:42:49	2026-08-24 16:44:27
\.


--
-- Data for Name: clearance_escalations; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."clearance_escalations" ("id", "reference", "student_id", "academic_year", "department", "kind", "title", "amount", "reason", "origin", "origin_id", "attachment_path", "attachment_original_name", "status", "requested_by", "requested_at", "decision_reason", "decided_by", "decided_at", "decision_snapshot", "acted_at", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: data_correction_requests; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."data_correction_requests" ("id", "student_id", "requested_by", "requester_role", "requester_name", "field_key", "current_value", "requested_value", "reason", "document_path", "document_name", "document_mime", "document_size", "status", "decided_by", "decided_at", "decision_note", "applied_value", "created_at", "updated_at") FROM stdin;
1	13	27	student	Mia joy Pabia	full_name	Pabia, Mia joy	Pabia, Mia jhoy	Itsdasd sd asds ad asd sad	correction-requests/13/5T3aRN7x8EpEdyLKGuoUx2wB2YDKWTm96AWCaHWy.png	AlagaVerse_OrgChart_Blueprint.png	image/png	437051	approved	3	2026-08-15 02:46:56	\N	Pabia, Mia jhoy	2026-08-15 02:24:11	2026-08-15 02:46:56
\.


--
-- Data for Name: document_reminders; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."document_reminders" ("id", "student_id", "admission_application_id", "admission_document_id", "student_name", "doc_key", "document_name", "deadline_at", "document_status", "recipient_name", "recipient_email", "reminder_type", "delivery_status", "general_note", "failure_reason", "sent_at", "sent_by", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: document_requests; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."document_requests" ("id", "reference", "student_id", "requested_by", "requester_role", "requester_name", "document_key", "document_label", "purpose", "copies", "note", "status", "clearance_snapshot", "school_to_school", "receiving_school", "receiving_contact", "receiving_email", "transfer_reason", "preferred_method", "record_request_id", "overridden_by", "overridden_at", "override_reason", "override_holds", "released_by", "released_at", "released_to", "claimed_at", "cancelled_at", "cancel_reason", "created_at", "updated_at") FROM stdin;
3	REQ-26-0001	10	2	parent	Maria Dela Cruz	good_moral	Certificate of Good Moral Character	Transferring to another school	1	\N	submitted	{"outcome":"waiting","checked_at":"2026-08-15T15:21:17+00:00","holds":[],"waiting":["Registrar","Guidance","Class Adviser","School Head"]}	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-15 15:21:16	2026-08-15 15:21:17
5	REQ-26-0003	10	2	parent	Maria Dela Cruz	enrollment_cert	Certificate of Enrollment	Transferring to another school	1	\N	processing	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-15 15:25:07	2026-08-15 15:25:08
6	REQ-26-0004	10	2	parent	Maria Dela Cruz	enrollment_cert	Certificate of Enrollment	Transferring to another school	1	\N	processing	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-15 15:35:25	2026-08-15 15:35:26
4	REQ-26-0002	10	2	parent	Maria Dela Cruz	enrollment_cert	Certificate of Enrollment	Transferring to another school	1	\N	cancelled	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-15 15:35:55	\N	2026-08-15 15:21:39	2026-08-15 15:35:55
8	REQ-26-0006	10	1	student	Juan Dela Cruz	sf9_ctc	Certified Copy of SF9 (Report Card)	Employment of parent or guardian	1	\N	submitted	{"outcome":"waiting","checked_at":"2026-08-18T14:53:03+00:00","holds":[],"waiting":["Registrar","Class Adviser"]}	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-18 14:53:03	2026-08-18 14:53:03
7	REQ-26-0005	10	1	student	Juan Dela Cruz	enrollment_cert	Certificate of Enrollment	Transferring to another school	1	\N	ready	\N	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	3	2026-08-19 02:46:37	Student	\N	\N	\N	2026-08-18 14:51:50	2026-08-19 02:46:37
9	REQ-26-0007	61	36	student	Jenny Joy Azores Orquiola	good_moral	Certificate of Good Moral Character	Scholarship application	1	\N	submitted	{"outcome":"waiting","checked_at":"2026-08-23T13:43:43+00:00","holds":[],"waiting":["Registrar","Guidance","Class Adviser","School Head"]}	f	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-23 13:43:42	2026-08-23 13:43:43
\.


--
-- Data for Name: document_request_events; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."document_request_events" ("id", "document_request_id", "actor_id", "actor_name", "event", "description", "visible_to_family", "created_at", "updated_at") FROM stdin;
3	3	2	Maria Dela Cruz	filed	Request received by the Registrar's Office — logged as REQ-26-0001.	t	2026-08-15 15:21:16	2026-08-15 15:21:16
4	3	\N	\N	clearance	Awaiting sign-off from Registrar, Guidance, Class Adviser and School Head.	t	2026-08-15 15:21:17	2026-08-15 15:21:17
5	4	2	Maria Dela Cruz	filed	Request received by the Registrar's Office — logged as REQ-26-0002.	t	2026-08-15 15:21:39	2026-08-15 15:21:39
6	4	\N	\N	clearance	No clearance is required for this document — sent for processing.	t	2026-08-15 15:21:40	2026-08-15 15:21:40
7	5	2	Maria Dela Cruz	filed	Request received by the Registrar's Office — logged as REQ-26-0003.	t	2026-08-15 15:25:07	2026-08-15 15:25:07
8	5	\N	\N	clearance	No clearance is required for this document — sent for processing.	t	2026-08-15 15:25:08	2026-08-15 15:25:08
9	6	2	Maria Dela Cruz	filed	Request received by the Registrar's Office — logged as REQ-26-0004.	t	2026-08-15 15:35:25	2026-08-15 15:35:25
10	6	\N	\N	clearance	No clearance is required for this document — sent for processing.	t	2026-08-15 15:35:26	2026-08-15 15:35:26
11	4	2	Maria Dela Cruz	cancelled	Cancelled by Maria Dela Cruz.	t	2026-08-15 15:35:55	2026-08-15 15:35:55
12	7	1	Juan Dela Cruz	filed	Request received by the Registrar's Office — logged as REQ-26-0005.	t	2026-08-18 14:51:50	2026-08-18 14:51:50
13	7	\N	\N	clearance	No clearance is required for this document — sent for processing.	t	2026-08-18 14:51:51	2026-08-18 14:51:51
14	8	1	Juan Dela Cruz	filed	Request received by the Registrar's Office — logged as REQ-26-0006.	t	2026-08-18 14:53:03	2026-08-18 14:53:03
15	8	\N	\N	clearance	This cannot be released yet — Registrar and Class Adviser have still to sign off. Nothing is needed from you; the Registrar is completing the clearance round.	t	2026-08-18 14:53:03	2026-08-18 14:53:03
16	7	3	Ana Reyes	released	Prepared and signed by the Registrar — ready for release to the student.	t	2026-08-19 02:46:38	2026-08-19 02:46:38
17	3	3	Ana Reyes	notified	The Registrar's Office sent a reminder about this request.	t	2026-08-19 06:32:04	2026-08-19 06:32:04
18	9	36	Jenny Joy Azores Orquiola	filed	Request received by the Registrar's Office — logged as REQ-26-0007.	t	2026-08-23 13:43:42	2026-08-23 13:43:42
19	9	\N	\N	clearance	This cannot be released yet — Registrar, Guidance, Class Adviser and School Head have still to sign off. Nothing is needed from you; the Registrar is completing the clearance round.	t	2026-08-23 13:43:43	2026-08-23 13:43:43
20	9	30	Jenny Ny Orquiola	notified	The Registrar's Office sent a reminder about this request.	t	2026-08-23 14:00:08	2026-08-23 14:00:08
\.


--
-- Data for Name: document_requirements; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."document_requirements" ("id", "doc_key", "grade_level", "applicant_type", "is_required", "created_at", "updated_at") FROM stdin;
1	psa	\N	\N	t	2026-08-22 03:42:45	2026-08-22 03:42:45
2	photo	\N	\N	t	2026-08-22 03:43:01	2026-08-22 03:43:01
3	sf9	\N	\N	t	2026-08-22 03:43:24	2026-08-22 03:43:24
4	voucher	Grade 11	\N	t	2026-08-22 03:45:01	2026-08-22 03:45:01
\.


--
-- Data for Name: enrollment_candidates; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."enrollment_candidates" ("id", "student_id", "from_academic_year", "to_academic_year", "from_grade_level", "to_grade_level", "outcome", "needs_strand_choice", "track", "strand", "status", "intent_confirmed_at", "intent_confirmed_by", "decline_reason", "section_id", "finalized_at", "finalized_by", "cancel_reason", "notes", "created_by", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: school_years; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."school_years" ("id", "academic_year", "status", "starts_on", "ends_on", "term_1_ends_on", "term_2_ends_on", "eosy_starts_on", "eosy_ends_on", "updated_by", "created_at", "updated_at") FROM stdin;
1	2026-2027	active	2026-07-22	2027-05-21	2026-10-22	2026-12-13	2027-06-24	2027-06-30	30	2026-08-22 03:01:35	2026-08-22 15:01:09
\.


--
-- Data for Name: enrollment_periods; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."enrollment_periods" ("id", "school_year_id", "period_key", "opens_on", "closes_on", "note", "created_at", "updated_at") FROM stdin;
2	1	re_enrollment	2026-08-22	2026-08-29	\N	2026-08-22 15:02:13	2026-08-22 15:02:13
3	1	regular	2026-08-22	2027-07-22	\N	2026-08-22 15:02:53	2026-08-22 15:02:53
\.


--
-- Data for Name: failed_jobs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."failed_jobs" ("id", "uuid", "connection", "queue", "payload", "exception", "failed_at") FROM stdin;
\.


--
-- Data for Name: fee_settings; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."fee_settings" ("id", "academic_year", "category", "scope_key", "amount", "updated_by", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: grade_level_settings; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."grade_level_settings" ("id", "grade_level", "band", "is_offered", "max_section_size", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: guidance_cases; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."guidance_cases" ("id", "case_no", "student_id", "category", "incident", "referred_by", "counselor_id", "status", "clearance_impact", "hold_reason", "opened_at", "resolved_at", "resolved_by", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: guidance_requirements; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."guidance_requirements" ("id", "student_id", "guidance_case_id", "kind", "title", "status", "assigned_hours", "rendered_hours", "due_at", "completed_at", "completed_by", "remarks", "created_at", "updated_at") FROM stdin;
1	16	\N	exit_interview	Exit interview — Transfer to another school	pending	\N	\N	\N	\N	\N	\N	2026-08-18 14:19:49	2026-08-18 14:19:49
\.


--
-- Data for Name: guidance_sessions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."guidance_sessions" ("id", "student_id", "guidance_case_id", "session_type", "session_date", "counselor_id", "service_classification", "follow_up_required", "next_action_at", "confidential_notes", "created_at", "updated_at") FROM stdin;
1	6	\N	Intervention session	2026-08-16	9	dasdasd	t	\N	dsd	2026-08-16 07:51:16	2026-08-16 07:51:16
\.


--
-- Data for Name: job_batches; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."job_batches" ("id", "name", "total_jobs", "pending_jobs", "failed_jobs", "failed_job_ids", "options", "cancelled_at", "created_at", "finished_at") FROM stdin;
\.


--
-- Data for Name: jobs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."jobs" ("id", "queue", "payload", "attempts", "reserved_at", "available_at", "created_at") FROM stdin;
\.


--
-- Data for Name: learner_imports; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."learner_imports" ("id", "reference", "user_id", "mode", "template", "file_name", "file_path", "academic_year", "grade_level", "section", "term", "track", "strand", "duplicate_policy", "enrollment_status", "rows_uploaded", "rows_ready", "rows_duplicate", "rows_invalid", "rows_imported", "rows_updated", "rows_skipped", "status", "committed_at", "created_at", "updated_at") FROM stdin;
18	IMP-2026-0001	3	new_intake	shs	MMSC-SF1-SHS-Import-Template-2026-2027 (1).xlsx	learner-imports/2026-08/mrPEn8pHzvh1xxUOI0zFpGgz8zMtHMv4OhLyuXti.xlsx	2026-2027	Grade 11	\N	term1	ACADEMIC TRACK	SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS	skip	temporarily_enrolled	4	4	0	0	4	0	0	committed	2026-08-18 13:28:59	2026-08-18 13:28:34	2026-08-18 13:28:59
19	IMP-2026-0002	3	new_intake	k10	MMSC-Learner-Import-K10 (1).csv	learner-imports/2026-08/hzbF1QcPU1Q8MIs1SvJ15bB6HXHEpkcWApSVlvQW.csv	2026-2027	\N	\N	\N	\N	\N	skip	temporarily_enrolled	3	0	0	3	0	0	0	validated	\N	2026-08-20 05:59:33	2026-08-20 05:59:33
20	IMP-2026-0003	3	new_intake	shs	MMSC-SF1-SHS-Import-Template-2026-2027 (2).xlsx	learner-imports/2026-08/MUQaWjnVsjFbIrC71t8wvFEkaMtX19qBdleQyKWt.xlsx	2026-2027	\N	\N	\N	\N	\N	skip	pending	1	0	0	1	0	0	0	validated	\N	2026-08-20 06:29:11	2026-08-20 06:29:11
21	IMP-2026-0004	3	new_intake	shs	MMSC-SF1-SHS-Import-Template-2026-2027 (2).xlsx	learner-imports/2026-08/FVBKYQfe4OjFUVdoo2FT5ycJm5MjV2DItJtVd0SG.xlsx	2026-2027	Grade 11	\N	\N	\N	\N	skip	pending	1	0	0	1	0	0	0	validated	\N	2026-08-20 06:29:59	2026-08-20 06:29:59
22	IMP-2026-0005	3	new_intake	shs	MMSC-SF1-SHS-Import-Template-2026-2027 (2).xlsx	learner-imports/2026-08/PXoziTh1oAT6VsaXPkQFEm3QhP30Ue0PZCjlMvFo.xlsx	2026-2027	Grade 11	\N	term1	ACADEMIC TRACK	SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS	skip	pending	1	1	0	0	1	0	0	committed	2026-08-20 06:32:05	2026-08-20 06:31:55	2026-08-20 06:32:05
23	IMP-2026-0006	3	new_intake	k10	MMSC-SF1-Import-Template-Grade-7-2026-2027.xls	learner-imports/2026-08/DXWVYxsS3AMEnpKXIrJZVFxH8UdWeCYzMFT9MQTa.xls	2026-2027	Grade 7	\N	\N	\N	\N	skip	temporarily_enrolled	20	20	0	0	20	0	0	committed	2026-08-20 14:41:51	2026-08-20 14:41:01	2026-08-20 14:41:51
24	IMP-2026-0007	3	new_intake	shs	MMSC-SF1-SHS-Import-Template-Grade-11-A-2026-2027.xlsx	learner-imports/2026-08/tKUKshxCm6a1dwOF3z2r8TvKRTULgs1pilI4I8co.xlsx	2026-2027	Grade 11	A	term1	ACADEMIC TRACK	SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS.	skip	officially_enrolled	20	3	17	0	0	0	0	validated	\N	2026-08-20 15:27:22	2026-08-20 15:27:22
25	IMP-2026-0008	3	new_intake	shs	MMSC-SF1-SHS-Import-Template-Grade-11-A-2026-2027.xlsx	learner-imports/2026-08/wTnei6vVtWhjhHTEyz5pSA0ofcQbkJCjFMHx3wJ9.xlsx	2026-2027	Grade 11	A	term1	ACADEMIC TRACK	SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS.	skip	officially_enrolled	20	20	0	0	20	0	0	committed	2026-08-20 15:30:53	2026-08-20 15:29:54	2026-08-20 15:30:53
\.


--
-- Data for Name: library_materials; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."library_materials" ("id", "accession_no", "title", "author", "category", "replacement_value", "status", "created_at", "updated_at") FROM stdin;
1	MMSC - 94234	Noli me tangere	J Rizz	Textbook	1500	lost	2026-08-16 10:47:40	2026-08-16 10:49:04
\.


--
-- Data for Name: library_loans; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."library_loans" ("id", "student_id", "library_material_id", "academic_year", "borrowed_at", "due_at", "returned_at", "status", "issued_by", "received_by", "remarks", "created_at", "updated_at") FROM stdin;
1	13	1	2026-2027	2026-08-16	2026-08-23	\N	lost	10	10	\N	2026-08-16 10:48:01	2026-08-16 10:49:04
\.


--
-- Data for Name: library_accountabilities; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."library_accountabilities" ("id", "reference", "student_id", "library_loan_id", "academic_year", "kind", "description", "status", "details", "raised_by", "resolved_at", "resolved_by", "resolution_reason", "created_at", "updated_at") FROM stdin;
1	LA-26-0001	13	1	2026-2027	lost	Lost: Noli me tangere	outstanding	\N	10	\N	\N	\N	2026-08-16 10:49:04	2026-08-16 10:49:04
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."migrations" ("id", "migration", "batch") FROM stdin;
1	0001_01_01_000000_create_users_table	1
2	0001_01_01_000001_create_cache_table	1
3	0001_01_01_000002_create_jobs_table	1
4	2026_08_06_082742_add_role_fields_to_users_table	2
5	2026_08_06_084247_add_staff_title_to_users_table	3
6	2026_08_06_084248_create_capabilities_table	3
7	2026_08_06_084249_create_role_permissions_table	3
8	2026_08_06_084250_create_access_requests_table	3
9	2026_08_06_084251_create_audit_logs_table	3
10	2026_08_08_103649_enable_row_level_security_on_public_tables	4
11	2026_08_08_203609_create_admission_applications_table	5
12	2026_08_08_203610_create_admission_documents_table	5
14	2026_08_10_090000_add_registrar_review_to_admission_tables	6
15	2026_08_11_090000_add_student_portal_opt_in_to_admission_applications	7
16	2026_08_11_120000_create_admission_assessment_tables	8
17	2026_08_12_090000_create_students_and_sections_tables	9
18	2026_08_13_090000_add_document_fulfillment_tracking	10
20	2026_08_14_090000_split_student_statuses_and_finalize_sectioning	11
22	2026_08_15_090000_create_student_withdrawals_table	12
23	2026_08_16_090000_create_school_calendar_dates_table	13
24	2026_08_17_090000_add_walk_in_flag_to_admission_applications	14
25	2026_08_18_090000_create_portal_request_tables	15
26	2026_08_19_090000_create_document_request_tables	16
27	2026_08_20_090000_create_student_report_cards_table	17
28	2026_08_20_090001_add_adviser_sighting_and_clearance_checklist	17
29	2026_08_21_090000_create_guidance_tables	18
30	2026_08_22_090000_create_library_and_accounting_charge_tables	19
31	2026_08_23_090000_create_canteen_tables	20
32	2026_08_24_090000_create_school_head_tables	21
33	2026_08_25_090000_create_learner_import_tables	22
34	2026_08_26_090000_rename_semester_to_term	23
35	2026_08_27_090000_normalise_strand_codes	24
36	2026_08_28_090000_scope_section_uniqueness_to_strand	25
37	2026_08_29_090000_create_student_subject_grades_table	26
38	2026_08_30_090000_add_source_provenance_to_students_and_documents	27
39	2026_08_31_090000_create_student_ledger_tables	28
40	2026_09_01_090000_drop_student_subject_grades	29
41	2026_09_01_090000_create_enrollment_candidates_table	30
42	2026_09_15_090000_create_school_settings_tables	31
43	2026_09_20_090000_create_admin_governance_tables	32
44	2026_09_20_100000_realign_permission_matrix	33
45	2026_09_20_110000_add_teaching_grade_levels_to_users	34
46	2026_09_25_090000_create_super_admin_tables	35
47	2026_09_28_090000_add_two_factor_to_users	36
48	2026_09_30_090000_expand_school_calendar_dates	37
49	2026_09_30_100000_create_announcements_table	37
\.


--
-- Data for Name: notification_settings; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."notification_settings" ("id", "setting_key", "enabled", "updated_by", "created_at", "updated_at") FROM stdin;
1	document_resubmission	t	3	2026-08-22 03:40:03	2026-08-22 03:40:10
\.


--
-- Data for Name: password_reset_tokens; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."password_reset_tokens" ("email", "token", "created_at") FROM stdin;
student@mmsc.edu.ph	$2y$12$XvW6gmcWiE8TyP6W5XnR6euB.2xbxxFd6niD9olestU9bN160vXu.	2026-08-08 02:03:18
\.


--
-- Data for Name: role_permissions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."role_permissions" ("id", "role", "capability_key", "level", "created_at", "updated_at") FROM stdin;
61	admin	student_records	view	2026-08-22 05:20:39	2026-08-22 05:53:52
62	registrar	student_records	full	2026-08-22 05:20:39	2026-08-22 05:20:39
63	adviser	student_records	own	2026-08-22 05:20:40	2026-08-22 05:20:40
64	accounting	student_records	view	2026-08-22 05:20:40	2026-08-22 05:20:40
65	school_head	student_records	view	2026-08-22 05:20:40	2026-08-22 05:20:40
66	guidance	student_records	view	2026-08-22 05:20:40	2026-08-22 05:20:40
67	library	student_records	view	2026-08-22 05:20:41	2026-08-22 05:20:41
68	canteen	student_records	none	2026-08-22 05:20:41	2026-08-22 05:20:41
69	admin	admission	view	2026-08-22 05:20:42	2026-08-22 05:20:42
70	registrar	admission	full	2026-08-22 05:20:42	2026-08-22 05:20:42
71	adviser	admission	none	2026-08-22 05:20:42	2026-08-22 05:20:42
72	accounting	admission	view	2026-08-22 05:20:42	2026-08-22 05:20:42
73	school_head	admission	view	2026-08-22 05:20:43	2026-08-22 05:20:43
74	guidance	admission	none	2026-08-22 05:20:43	2026-08-22 05:20:43
75	library	admission	none	2026-08-22 05:20:43	2026-08-22 05:20:43
76	canteen	admission	none	2026-08-22 05:20:43	2026-08-22 05:20:43
77	admin	documents	view	2026-08-22 05:20:44	2026-08-22 05:20:44
78	registrar	documents	full	2026-08-22 05:20:44	2026-08-22 05:20:44
79	adviser	documents	view	2026-08-22 05:20:44	2026-08-22 05:20:44
80	accounting	documents	none	2026-08-22 05:20:45	2026-08-22 05:20:45
81	school_head	documents	view	2026-08-22 05:20:45	2026-08-22 05:20:45
82	guidance	documents	none	2026-08-22 05:20:45	2026-08-22 05:20:45
83	library	documents	none	2026-08-22 05:20:46	2026-08-22 05:20:46
84	canteen	documents	none	2026-08-22 05:20:46	2026-08-22 05:20:46
85	admin	grades	none	2026-08-22 05:20:46	2026-08-22 05:20:46
86	registrar	grades	view	2026-08-22 05:20:47	2026-08-22 05:20:47
87	adviser	grades	own	2026-08-22 05:20:47	2026-08-22 05:20:47
88	accounting	grades	none	2026-08-22 05:20:47	2026-08-22 05:20:47
89	school_head	grades	view	2026-08-22 05:20:47	2026-08-22 05:20:47
90	guidance	grades	none	2026-08-22 05:20:48	2026-08-22 05:20:48
91	library	grades	none	2026-08-22 05:20:48	2026-08-22 05:20:48
92	canteen	grades	none	2026-08-22 05:20:48	2026-08-22 05:20:48
93	admin	promotion	none	2026-08-22 05:20:49	2026-08-22 05:20:49
94	registrar	promotion	full	2026-08-22 05:20:49	2026-08-22 05:20:49
95	adviser	promotion	own	2026-08-22 05:20:49	2026-08-22 05:20:49
96	accounting	promotion	none	2026-08-22 05:20:50	2026-08-22 05:20:50
97	school_head	promotion	full	2026-08-22 05:20:50	2026-08-22 05:20:50
98	guidance	promotion	none	2026-08-22 05:20:50	2026-08-22 05:20:50
99	library	promotion	none	2026-08-22 05:20:50	2026-08-22 05:20:50
100	canteen	promotion	none	2026-08-22 05:20:51	2026-08-22 05:20:51
101	admin	accounting	view	2026-08-22 05:20:51	2026-08-22 05:20:51
102	registrar	accounting	view	2026-08-22 05:20:51	2026-08-22 05:20:51
103	adviser	accounting	none	2026-08-22 05:20:52	2026-08-22 05:20:52
104	accounting	accounting	full	2026-08-22 05:20:52	2026-08-22 05:20:52
105	school_head	accounting	view	2026-08-22 05:20:52	2026-08-22 05:20:52
106	guidance	accounting	none	2026-08-22 05:20:53	2026-08-22 05:20:53
107	library	accounting	none	2026-08-22 05:20:53	2026-08-22 05:20:53
108	canteen	accounting	own	2026-08-22 05:20:53	2026-08-22 05:20:53
109	admin	clearance	view	2026-08-22 05:20:54	2026-08-22 05:20:54
110	registrar	clearance	view	2026-08-22 05:20:54	2026-08-22 05:20:54
111	adviser	clearance	own	2026-08-22 05:20:54	2026-08-22 05:20:54
112	accounting	clearance	own	2026-08-22 05:20:54	2026-08-22 05:20:54
113	school_head	clearance	full	2026-08-22 05:20:55	2026-08-22 05:20:55
114	guidance	clearance	own	2026-08-22 05:20:55	2026-08-22 05:20:55
115	library	clearance	own	2026-08-22 05:20:55	2026-08-22 05:20:55
116	canteen	clearance	own	2026-08-22 05:20:55	2026-08-22 05:20:55
117	admin	eosy_rollover	none	2026-08-22 05:20:56	2026-08-22 05:20:56
118	registrar	eosy_rollover	full	2026-08-22 05:20:56	2026-08-22 05:20:56
119	adviser	eosy_rollover	none	2026-08-22 05:20:57	2026-08-22 05:20:57
120	accounting	eosy_rollover	none	2026-08-22 05:20:57	2026-08-22 05:20:57
121	school_head	eosy_rollover	view	2026-08-22 05:20:57	2026-08-22 05:20:57
122	guidance	eosy_rollover	none	2026-08-22 05:20:57	2026-08-22 05:20:57
123	library	eosy_rollover	none	2026-08-22 05:20:58	2026-08-22 05:20:58
124	canteen	eosy_rollover	none	2026-08-22 05:20:58	2026-08-22 05:20:58
125	admin	user_accounts	full	2026-08-22 05:20:58	2026-08-22 05:20:58
126	registrar	user_accounts	none	2026-08-22 05:20:59	2026-08-22 05:20:59
127	adviser	user_accounts	none	2026-08-22 05:20:59	2026-08-22 05:20:59
128	accounting	user_accounts	none	2026-08-22 05:20:59	2026-08-22 05:20:59
129	school_head	user_accounts	none	2026-08-22 05:20:59	2026-08-22 05:20:59
130	guidance	user_accounts	none	2026-08-22 05:21:00	2026-08-22 05:21:00
131	library	user_accounts	none	2026-08-22 05:21:00	2026-08-22 05:21:00
132	canteen	user_accounts	none	2026-08-22 05:21:00	2026-08-22 05:21:00
133	admin	system_settings	full	2026-08-22 05:21:01	2026-08-22 05:21:01
134	registrar	system_settings	own	2026-08-22 05:21:01	2026-08-22 05:21:01
135	adviser	system_settings	none	2026-08-22 05:21:01	2026-08-22 05:21:01
136	accounting	system_settings	none	2026-08-22 05:21:02	2026-08-22 05:21:02
137	school_head	system_settings	view	2026-08-22 05:21:02	2026-08-22 05:21:02
138	guidance	system_settings	none	2026-08-22 05:21:02	2026-08-22 05:21:02
139	library	system_settings	none	2026-08-22 05:21:02	2026-08-22 05:21:02
140	canteen	system_settings	none	2026-08-22 05:21:03	2026-08-22 05:21:03
141	admin	audit_logs	full	2026-08-22 05:21:03	2026-08-22 05:21:03
143	adviser	audit_logs	own	2026-08-22 05:21:04	2026-08-22 05:21:04
144	accounting	audit_logs	own	2026-08-22 05:21:04	2026-08-22 05:21:04
145	school_head	audit_logs	view	2026-08-22 05:21:04	2026-08-22 05:21:04
146	guidance	audit_logs	own	2026-08-22 05:21:05	2026-08-22 05:21:05
147	library	audit_logs	own	2026-08-22 05:21:05	2026-08-22 05:21:05
148	canteen	audit_logs	own	2026-08-22 05:21:05	2026-08-22 05:21:05
142	registrar	audit_logs	full	2026-08-22 05:21:03	2026-08-22 05:33:07
\.


--
-- Data for Name: rollover_runs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."rollover_runs" ("id", "reference", "from_academic_year", "to_academic_year", "created_count", "skipped_count", "candidate_ids", "run_by", "reversed_at", "reversed_by", "reverse_reason", "reversed_count", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: school_head_assignments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."school_head_assignments" ("id", "user_id", "scope", "assigned_by", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: school_profiles; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."school_profiles" ("id", "name", "deped_school_id", "region", "division", "district", "curriculum", "address", "contact_number", "email", "registrar_name", "principal_name", "updated_by", "created_at", "updated_at") FROM stdin;
1	My Messiah School of Cavite	408921	Region IV-A	Cavite Province	Dasmarinas East	K to 12	\N	\N	\N	Ma. Rosario Cruz	Dr. Grace Villanueva	4	2026-08-22 05:33:12	2026-08-22 05:33:12
\.


--
-- Data for Name: school_record_requests; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."school_record_requests" ("id", "reference", "direction", "student_id", "learner_name", "learner_level", "school_name", "school_address", "contact_person", "contact_email", "contact_phone", "documents", "reason", "method", "notes", "status", "sent_at", "next_followup_at", "followup_count", "last_followup_at", "received_at", "record_received_at", "verified_at", "transmitted_at", "acknowledged_at", "closed_at", "attachment_path", "attachment_name", "released_to", "release_method", "release_note", "created_by", "created_at", "updated_at") FROM stdin;
3	OUT-26-0001	outbound	13	jhoy, Pabia, Mia	Grade 11	dnnhs	burol	jenny	orquiolajennyjoy@gmail.com	\N	["sf10"]	Transfer in	email	\N	sent	2026-08-15 15:43:10	2026-08-22 15:43:10	0	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	3	2026-08-15 15:43:10	2026-08-15 15:43:10
4	INB-26-0001	inbound	13	jhoy, Pabia, Mia	Grade 11	Test Sending School	\N	\N	\N	\N	["sf10"]	\N	\N	\N	preparing	\N	\N	0	\N	2026-08-15 00:00:00	\N	\N	\N	\N	\N	record-transfers/inbound/wYLwE3eeWARMH4yyIi3aBE25VThpBs4A1XXqMBWl.pdf	repro_test.pdf	\N	\N	\N	3	2026-08-15 16:02:24	2026-08-15 16:03:22
5	INB-26-0002	inbound	13	jhoy, Pabia, Mia	Grade 11	Test Sending School	\N	\N	\N	\N	["sf10"]	\N	\N	\N	logged	\N	\N	0	\N	2026-08-15 00:00:00	\N	\N	\N	\N	\N	record-transfers/inbound/mCjr1jXrBDShVpb8nGpEtxttILVX4WwIw35gtGgV.pdf	repro_test.pdf	\N	\N	\N	3	2026-08-15 16:03:36	2026-08-15 16:03:36
6	INB-26-0003	inbound	13	jhoy, Pabia, Mia	Grade 11	Test Sending School	\N	\N	\N	\N	["sf10"]	\N	\N	\N	logged	\N	\N	0	\N	2026-08-15 00:00:00	\N	\N	\N	\N	\N	record-transfers/inbound/Sa27XrPeJxvi3ZamD22k8XdAnoyfLNwH6pKWCF0h.pdf	repro_test.pdf	\N	\N	\N	3	2026-08-15 16:05:37	2026-08-15 16:05:37
7	INB-26-0004	inbound	13	jhoy, Pabia, Mia	Grade 11	Test Sending School	\N	\N	\N	\N	["sf10"]	\N	\N	\N	logged	\N	\N	0	\N	2026-08-15 00:00:00	\N	\N	\N	\N	\N	record-transfers/inbound/9bHRkblMUjVDfJIJIZcqEag1qcBnM5A7bMeUD8eL.pdf	repro_test.pdf	\N	\N	\N	3	2026-08-15 16:07:18	2026-08-15 16:07:18
9	OUT-26-0002	outbound	16	Fernandez, John Paul Navarro	Grade 11	St. Jerome Academy	JAcedemy@edu.ph	Hans Gayon	\N	947382928	["sf10"]	Transfer in	email	\N	sent	2026-08-20 10:55:44	2026-08-27 10:55:44	0	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	\N	3	2026-08-20 10:55:44	2026-08-20 10:55:44
\.


--
-- Data for Name: school_record_events; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."school_record_events" ("id", "school_record_request_id", "actor_id", "actor_name", "event", "description", "channel", "outcome", "created_at", "updated_at") FROM stdin;
3	3	3	Ana Reyes	sent	Request sent to dnnhs.	Official school email	\N	2026-08-15 15:43:11	2026-08-15 15:43:11
4	4	3	Ana Reyes	logged	Request letter received from Test Sending School.	\N	\N	2026-08-15 16:02:25	2026-08-15 16:02:25
5	4	3	Ana Reyes	preparing	Record being prepared for transmittal.	\N	\N	2026-08-15 16:03:22	2026-08-15 16:03:22
6	5	3	Ana Reyes	logged	Request letter received from Test Sending School.	\N	\N	2026-08-15 16:03:36	2026-08-15 16:03:36
7	6	3	Ana Reyes	logged	Request letter received from Test Sending School.	\N	\N	2026-08-15 16:05:37	2026-08-15 16:05:37
8	7	3	Ana Reyes	logged	Request letter received from Test Sending School.	\N	\N	2026-08-15 16:07:18	2026-08-15 16:07:18
10	9	3	Ana Reyes	sent	Request sent to St. Jerome Academy.	Official school email	\N	2026-08-20 10:55:44	2026-08-20 10:55:44
\.


--
-- Data for Name: section_transfer_requests; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."section_transfer_requests" ("id", "student_id", "requested_by", "requester_role", "requester_name", "from_section_id", "to_section_id", "from_section_label", "to_section_label", "reason", "status", "decided_by", "decided_at", "decision_note", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: security_incidents; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."security_incidents" ("id", "reference", "type", "severity", "status", "discovered_at", "reported_by", "reporter_name", "description", "affected_scope", "containment_action", "resolution", "notifiable", "notifiability_reason", "notifiability_decided_at", "notifiability_decided_by", "notification_status", "notification_note", "created_at", "updated_at") FROM stdin;
3	SI-26-0001	unusual_export	warning	open	2026-08-22 08:52:00	5	Sys Admin	Multiple Data Export	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 00:53:12	2026-08-24 00:53:12
\.


--
-- Data for Name: security_incident_events; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."security_incident_events" ("id", "security_incident_id", "kind", "summary", "actor_id", "actor_name", "created_at") FROM stdin;
4	3	status	Incident logged as Warning.	5	Sys Admin	2026-08-24 00:53:12
\.


--
-- Data for Name: security_policies; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."security_policies" ("id", "require_2fa_for_privileged", "failed_login_threshold", "session_timeout_minutes", "password_min_length", "password_requires_upper", "password_requires_number", "updated_by", "created_at", "updated_at") FROM stdin;
1	f	5	30	8	t	t	5	2026-08-24 02:09:04	2026-08-24 02:09:04
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."sessions" ("id", "user_id", "ip_address", "user_agent", "payload", "last_activity") FROM stdin;
Gdk6qBrk3qbb0oyrRjHumHqyn1qgVt8yqYVG2AMM	\N	127.0.0.1	curl/8.18.0	YTozOntzOjY6Il90b2tlbiI7czo0MDoiT1FoTHhwdXVIblB5Z28wdkNOT3YxaUx2d0o4TUtob3lzSFNlSHplViI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzQ6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9wb3J0YWwtbG9naW4iO3M6NToicm91dGUiO3M6MTI6InBvcnRhbC5sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=	1787290091
aOJKWbsWirBHMM2O0X7zYI2fawX8bPVyY04NUcxp	3	127.0.0.1	curl/8.18.0	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiU3B2Z2xKcnY2aWxSVXRyd21mRWd2enV3c3ZQdUFyNnBUZ1hjaU1BOCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODE5OS9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787292949
ZQzbSjFvM2OW7q5efHSB9AhJEzuyaFzshxk6leZD	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiUFlsZ0t2TDJUSW1QVUhtS3hyYjh4eE41aWFNNkR1Y2Z0RkdDNlZoWiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787290601
9INLUCfd2JiKTlvnEFMq4A3xQLb72qZXIzrsZVoz	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiVkxZbXJleWV1b0JrampoMjB0RUxlTTZTa21YZ250QlBCTE5FdEx5ZyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787290656
gOIJymeYXZ3SItQ1hJGq0cabyYFEGFXsVBiEaU5e	\N	127.0.0.1	curl/8.18.0	YTozOntzOjY6Il90b2tlbiI7czo0MDoiYjVmTkpFazdKcldhMzBETHhMQ255WlZFQ2ZhNHlXWUhZR093bHJ4VSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzQ6Imh0dHA6Ly8xMjcuMC4wLjE6ODE5OS9wb3J0YWwtbG9naW4iO3M6NToicm91dGUiO3M6MTI6InBvcnRhbC5sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=	1787292859
FCv2O2AVdmWt60XmNJS2qwm0v6Ed1gCRaSOFoUhS	3	127.0.0.1	curl/8.18.0	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiVUZXaHJNM0EzNm5wMUpsZ0RlSEZLUEJCUmIyNjBOUHRReWlmMGpHbyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODE5OS9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787293020
4U5YunJICULXegFRbs2dXJVVQX7ahBQPTNcp6X8h	\N	127.0.0.1	curl/8.18.0	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiSkV5cnRpTHJNR2xhZFA2eFFOMDk1Sm01ZU1TdGJyVjBTTkxET1FsbCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODE5OS9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjM6InVybCI7YToxOntzOjg6ImludGVuZGVkIjtzOjMxOiJodHRwOi8vMTI3LjAuMC4xOjgxOTkvcmVnaXN0cmFyIjt9fQ==	1787292874
8JL8h4xNE73dq2zjdhCCDpjyqdTT0ncKtIjvFsXR	\N	127.0.0.1	curl/8.18.0	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiNndGR0U4N2tqSHI5b3FoYzJ2bEFqZ0lTeDZ4MzNnajFjV0l5bDlWVCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODE5OS9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjM6InVybCI7YToxOntzOjg6ImludGVuZGVkIjtzOjMxOiJodHRwOi8vMTI3LjAuMC4xOjgxOTkvcmVnaXN0cmFyIjt9fQ==	1787292900
bSlUorHQyLQhL9XR8QAA0IME8VARSAy6oVdYoQME	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiU1B4amlXd2JVYTF4cjc4azhTZ2ltNmhBbVZlbHI0bFRhTUNCUHFpdyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787290497
BSHLzfLzLUWTQJIWiPYmMPg0Dbkm3xwaJ08qVlXB	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoibU1ad1d3Wm5zSU82b3YzUHlHZGtmanhBN2Faa0VObHJkajc4N3gyNCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIveWVhci1lbmQiO3M6NToicm91dGUiO3M6MjQ6InJlZ2lzdHJhci55ZWFyLWVuZC5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjM7fQ==	1787290768
5Qpecz4ioHdoULJaUHXxsPP6W1XNv5auQVSrJpbV	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoieTk2Zmsxb0ptTU5BSDNjVmRPRkphNVV4REprUmNxYjQyVGI5SFpFTyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIveWVhci1lbmQiO3M6NToicm91dGUiO3M6MjQ6InJlZ2lzdHJhci55ZWFyLWVuZC5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjM7fQ==	1787290839
jYMSX9qpb2ZovYUpb7Pw4TvWy6guzLFlUXxlpu6f	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoic3Nkb0xNQ3ZzS3Nkb0lrempsQnZOTXRZNEdoNFdvbFVPVG9zcGdjaiI7czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MztzOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czo0MDoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL3JlZ2lzdHJhci95ZWFyLWVuZCI7czo1OiJyb3V0ZSI7czoyNDoicmVnaXN0cmFyLnllYXItZW5kLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==	1787291111
zByo38Q99qtMmSDOQkSDLb1u32Kc7bUuASG6PVjU	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiQkloc3V6Wk9UQlRNRDhmNHlSWmN3VUlXcFdGRWFZWE8xRm8xOWdNViI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787290188
HbF39jVC6q8PZlAEzqkUWn8oGhzgKRvAM4KeLmzs	\N	127.0.0.1	curl/8.18.0	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiSnFQYjE0cTZjMERiUHNzbHphcDJ2TzdBUVNKRXdtT25tM21FQWlBcSI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozMToiaHR0cDovL2xvY2FsaG9zdDo4MTM3L3JlZ2lzdHJhciI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjMxOiJodHRwOi8vbG9jYWxob3N0OjgxMzcvcmVnaXN0cmFyIjtzOjU6InJvdXRlIjtzOjE2OiJyZWdpc3RyYXIucG9ydGFsIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==	1787290398
rLyYtikWiW7mW3MnQNuPFj9Un67oNKJUiLXPQq20	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.134.0 Chrome/148.0.7778.280 Electron/42.8.1 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiVm1wQnRHeFpCQlAzR2g4MVcxN2lkSWh3aTRDZUFrNzVQZkxRS3I4NCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787292445
WtvjCEFpctH43uppeqEqXXhT33x023wLSjDzVWb6	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoidVBPNEV1dnBCSkdNT3FIWjc0ZW1CYnVOcFR0ZExBTkFSOFMySUZjWiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIiO3M6NToicm91dGUiO3M6MTY6InJlZ2lzdHJhci5wb3J0YWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=	1787290394
WTaQaN00sch753ESqtfxNbHX0pmy24V7lZiKKDbv	3	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/151.0.7922.34 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiWHExOXNhMWxWQ01WZWt5Um5NNUN3d0tGSm45Q3VMMDNod2VUcnNCVCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTY6Imh0dHA6Ly9sb2NhbGhvc3Q6ODEzNy9yZWdpc3RyYXIveWVhci1lbmQvc2VjdGlvbnMvMTMvc2Y1IjtzOjU6InJvdXRlIjtzOjMxOiJyZWdpc3RyYXIueWVhci1lbmQuc2VjdGlvbnMuc2Y1Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6Mzt9	1787290942
\.


--
-- Data for Name: student_academic_records; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_academic_records" ("id", "student_id", "school_year", "grade_level", "section_name", "school", "average", "eosy_result", "source", "created_at", "updated_at") FROM stdin;
2	15	2026-2027	Grade 11	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-18 13:28:50	2026-08-18 13:28:50
3	16	2026-2027	Grade 11	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-18 13:28:52	2026-08-18 13:28:52
4	17	2026-2027	Grade 11	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-18 13:28:54	2026-08-18 13:28:54
5	18	2026-2027	Grade 11	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-18 13:28:56	2026-08-18 13:28:56
6	19	2026-2027	Grade 11	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 06:32:04	2026-08-20 06:32:04
7	21	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:12	2026-08-20 14:41:12
8	22	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:14	2026-08-20 14:41:14
9	23	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:16	2026-08-20 14:41:16
10	24	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:19	2026-08-20 14:41:19
11	25	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:21	2026-08-20 14:41:21
12	26	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:23	2026-08-20 14:41:23
13	27	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:25	2026-08-20 14:41:25
14	28	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:27	2026-08-20 14:41:27
15	29	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:29	2026-08-20 14:41:29
16	30	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:31	2026-08-20 14:41:31
17	31	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:33	2026-08-20 14:41:33
18	32	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:35	2026-08-20 14:41:35
19	33	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:37	2026-08-20 14:41:37
20	34	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:39	2026-08-20 14:41:39
21	35	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:41	2026-08-20 14:41:41
22	36	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:43	2026-08-20 14:41:43
23	37	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:44	2026-08-20 14:41:44
24	38	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:46	2026-08-20 14:41:46
25	39	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:48	2026-08-20 14:41:48
26	40	2026-2027	Grade 7	\N	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 14:41:50	2026-08-20 14:41:50
27	41	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:08	2026-08-20 15:30:08
28	42	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:10	2026-08-20 15:30:10
29	43	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:12	2026-08-20 15:30:12
30	44	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:14	2026-08-20 15:30:14
31	45	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:16	2026-08-20 15:30:16
32	46	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:19	2026-08-20 15:30:19
33	47	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:21	2026-08-20 15:30:21
34	48	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:24	2026-08-20 15:30:24
35	49	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:26	2026-08-20 15:30:26
36	50	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:28	2026-08-20 15:30:28
37	51	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:30	2026-08-20 15:30:30
38	52	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:32	2026-08-20 15:30:32
39	53	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:34	2026-08-20 15:30:34
40	54	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:36	2026-08-20 15:30:36
41	55	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:38	2026-08-20 15:30:38
42	56	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:40	2026-08-20 15:30:40
43	57	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:42	2026-08-20 15:30:42
44	58	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:45	2026-08-20 15:30:45
45	59	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:47	2026-08-20 15:30:47
46	60	2026-2027	Grade 11	Grade 11 — A STEM	My Messiah School of Cavite	\N	\N	mmsc	2026-08-20 15:30:49	2026-08-20 15:30:49
\.


--
-- Data for Name: student_assessments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_assessments" ("id", "student_id", "academic_year", "grade_level", "strand", "payment_plan", "subsidy_type", "subsidy_amount", "subsidy_reference", "status", "assessed_by", "finalized_at", "voided_at", "voided_by", "void_reason", "notes", "created_at", "updated_at") FROM stdin;
4	15	2026-2027	Grade 11	STEM	semestral	ESC	5000	\N	finalized	7	2026-08-20 13:48:27	\N	\N	\N	\N	2026-08-20 13:47:59	2026-08-20 13:48:27
5	16	2026-2027	Grade 11	STEM	annual	\N	0	\N	finalized	7	2026-08-20 13:49:16	\N	\N	\N	\N	2026-08-20 13:48:55	2026-08-20 13:49:16
6	17	2026-2027	Grade 11	STEM	quarterly	\N	0	\N	finalized	7	2026-08-20 13:51:28	\N	\N	\N	\N	2026-08-20 13:50:03	2026-08-20 13:51:28
\.


--
-- Data for Name: student_assessment_items; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_assessment_items" ("id", "student_assessment_id", "category", "label", "note", "amount", "sort_order", "created_at", "updated_at") FROM stdin;
7	4	tuition	Tuition Fee — Grade 11	\N	17500	10	2026-08-20 13:48:01	2026-08-20 13:48:01
8	4	miscellaneous	Miscellaneous Fee	\N	2000	20	2026-08-20 13:48:01	2026-08-20 13:48:01
9	4	discount	ESC grant	\N	5000	900	2026-08-20 13:48:01	2026-08-20 13:48:01
10	5	tuition	Tuition Fee — Grade 11	\N	17500	10	2026-08-20 13:48:55	2026-08-20 13:48:55
11	5	miscellaneous	Miscellaneous Fee	\N	2000	20	2026-08-20 13:48:55	2026-08-20 13:48:55
12	6	tuition	Tuition Fee — Grade 11	\N	17500	10	2026-08-20 13:50:03	2026-08-20 13:50:03
13	6	miscellaneous	Miscellaneous Fee	\N	2000	20	2026-08-20 13:50:03	2026-08-20 13:50:03
\.


--
-- Data for Name: student_clearances; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_clearances" ("id", "student_id", "academic_year", "department", "status", "reason", "updated_by", "created_at", "updated_at", "checklist") FROM stdin;
6	13	2026-2027	guidance	cleared	\N	9	2026-08-16 07:51:52	2026-08-16 07:51:52	\N
9	10	2026-2027	library	cleared	\N	10	2026-08-16 10:48:30	2026-08-16 10:48:30	\N
11	10	2026-2027	canteen	cleared	\N	8	2026-08-16 14:46:00	2026-08-16 14:46:00	{"balance_at_signoff":0,"confirmed_no_liability":true}
10	13	2026-2027	canteen	pending	\N	7	2026-08-16 14:43:51	2026-08-16 15:02:42	\N
13	16	2026-2027	canteen	pending	\N	\N	2026-08-18 14:19:47	2026-08-18 14:19:47	\N
15	16	2026-2027	library	pending	\N	\N	2026-08-18 14:19:48	2026-08-18 14:19:48	\N
16	16	2026-2027	adviser	pending	\N	\N	2026-08-18 14:19:48	2026-08-18 14:19:48	\N
17	16	2026-2027	registrar	pending	\N	\N	2026-08-18 14:19:48	2026-08-18 14:19:48	\N
18	16	2026-2027	school_head	pending	\N	\N	2026-08-18 14:19:48	2026-08-18 14:19:48	\N
14	16	2026-2027	guidance	uncleared	Exit interview pending	\N	2026-08-18 14:19:47	2026-08-18 14:19:50	\N
23	17	2026-2027	accounting	uncleared	Outstanding school fees: ₱19,500	7	2026-08-20 13:51:29	2026-08-20 13:51:30	\N
22	16	2026-2027	accounting	uncleared	Outstanding school fees: ₱2,000	7	2026-08-20 13:49:17	2026-08-20 14:02:46	\N
8	13	2026-2027	library	pending	\N	7	2026-08-16 10:48:02	2026-08-20 14:18:21	\N
24	41	2026-2027	adviser	pending	\N	6	2026-08-20 15:45:20	2026-08-21 00:12:04	\N
27	61	2026-2027	guidance	cleared	\N	9	2026-08-23 13:55:35	2026-08-23 13:55:35	\N
21	15	2026-2027	accounting	pending	\N	7	2026-08-20 13:48:29	2026-08-24 16:42:24	\N
28	41	2026-2027	accounting	cleared	\N	7	2026-08-24 16:55:35	2026-08-24 16:55:35	\N
\.


--
-- Data for Name: student_payments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_payments" ("id", "student_id", "academic_year", "or_number", "amount", "method", "reference_no", "remarks", "paid_at", "received_by", "cashier_drawer_session_id", "voided_at", "voided_by", "void_reason", "created_at", "updated_at") FROM stdin;
2	16	2026-2027	OR-26-00005	17500	cash	\N	\N	2026-08-20 14:02:44	7	\N	\N	\N	\N	2026-08-20 14:02:44	2026-08-20 14:02:44
3	15	2026-2027	OR-26-00006	19500	cash	\N	\N	2026-08-24 16:42:22	7	\N	\N	\N	\N	2026-08-24 16:42:22	2026-08-24 16:42:22
\.


--
-- Data for Name: student_payment_allocations; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_payment_allocations" ("id", "student_payment_id", "student_assessment_item_id", "amount", "created_at", "updated_at") FROM stdin;
2	2	10	17500	2026-08-20 14:02:44	2026-08-20 14:02:44
3	3	7	17500	2026-08-24 16:42:22	2026-08-24 16:42:22
4	3	8	2000	2026-08-24 16:42:22	2026-08-24 16:42:22
\.


--
-- Data for Name: student_report_cards; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_report_cards" ("id", "student_id", "academic_year", "section_id", "adviser_id", "general_average", "eosy_result", "back_subjects", "honors", "honors_eligibility", "honors_note", "remarks", "sf9_path", "sf9_original_name", "status", "submitted_at", "submitted_by", "reviewed_at", "reviewed_by", "published_at", "published_by", "returned_reason", "returned_at", "returned_by", "created_at", "updated_at", "term") FROM stdin;
33	10	2026-2027	\N	\N	96.99	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:39:22	2026-08-24 16:39:22	term1
4	51	2026-2027	13	6	90.00	promoted	\N	with_honors	qualified	Qualified — 90.00 meets the 90.00 criterion for With Honors.	\N	\N	\N	for_review	2026-08-24 16:39:51	6	\N	\N	\N	\N	\N	\N	\N	2026-08-20 17:25:38	2026-08-24 16:39:51	term1
2	41	2026-2027	13	6	91.20	promoted	\N	with_honors	qualified	Qualified — 91.20 meets the 90.00 criterion for With Honors.	\N	\N	\N	published	2026-08-20 16:04:03	6	2026-08-22 06:55:59	30	2026-08-22 06:56:23	30	\N	\N	\N	2026-08-20 16:04:02	2026-08-22 06:56:23	term1
10	42	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:46	2026-08-24 16:38:46	term1
11	43	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:46	2026-08-24 16:38:46	term1
12	44	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:47	2026-08-24 16:38:47	term1
13	16	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:47	2026-08-24 16:38:48	term1
14	17	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:48	2026-08-24 16:38:48	term1
15	45	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:49	2026-08-24 16:38:49	term1
16	18	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:49	2026-08-24 16:38:49	term1
17	46	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:50	2026-08-24 16:38:50	term1
18	47	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:50	2026-08-24 16:38:50	term1
19	48	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:51	2026-08-24 16:38:51	term1
20	49	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:51	2026-08-24 16:38:52	term1
21	50	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:52	2026-08-24 16:38:52	term1
9	15	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:33:49	2026-08-24 16:38:53	term1
22	52	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:53	2026-08-24 16:38:53	term1
23	53	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:54	2026-08-24 16:38:54	term1
24	54	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:54	2026-08-24 16:38:55	term1
25	13	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:55	2026-08-24 16:38:55	term1
26	55	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:55	2026-08-24 16:38:56	term1
27	56	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:56	2026-08-24 16:38:56	term1
28	57	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:57	2026-08-24 16:38:57	term1
29	58	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:57	2026-08-24 16:38:57	term1
30	19	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:58	2026-08-24 16:38:58	term1
31	59	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:58	2026-08-24 16:38:58	term1
32	60	2026-2027	\N	\N	90.00	\N	\N	\N	\N	\N	\N	\N	\N	draft	\N	\N	\N	\N	\N	\N	\N	\N	\N	2026-08-24 16:38:59	2026-08-24 16:38:59	term1
\.


--
-- Data for Name: student_withdrawals; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."student_withdrawals" ("id", "student_id", "effective_date", "reason", "destination_school", "letter_path", "letter_original_name", "charge_amount", "charge_percent", "charge_band", "charge_basis", "status", "outcome_status", "previous_student_status", "submitted_by", "submitted_at", "completed_by", "completed_at", "cancel_reason", "created_at", "updated_at") FROM stdin;
2	16	2026-08-18	Transfer to another school	\N	\N	\N	17500	100.00	After the 2nd week of classes	Art. XIII Sec. 66, Manual of Regulations for Private Schools · classes opened Aug 3, 2026	pending_clearance	transferred_out	active	3	2026-08-18 14:19:46	\N	\N	\N	2026-08-18 14:19:46	2026-08-18 14:19:46
\.


--
-- Data for Name: system_backups; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY "public"."system_backups" ("id", "reference", "kind", "status", "disk", "path", "size_bytes", "driver", "error", "started_at", "finished_at", "verified_at", "verified_by", "created_by", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: buckets; Type: TABLE DATA; Schema: storage; Owner: supabase_storage_admin
--

COPY "storage"."buckets" ("id", "name", "owner", "created_at", "updated_at", "public", "avif_autodetection", "file_size_limit", "allowed_mime_types", "owner_id", "type") FROM stdin;
\.


--
-- Data for Name: buckets_analytics; Type: TABLE DATA; Schema: storage; Owner: supabase_storage_admin
--

COPY "storage"."buckets_analytics" ("name", "type", "format", "created_at", "updated_at", "id", "deleted_at") FROM stdin;
\.


--
-- Data for Name: buckets_vectors; Type: TABLE DATA; Schema: storage; Owner: supabase_storage_admin
--

COPY "storage"."buckets_vectors" ("id", "type", "created_at", "updated_at") FROM stdin;
\.


--
-- Data for Name: objects; Type: TABLE DATA; Schema: storage; Owner: supabase_storage_admin
--

COPY "storage"."objects" ("id", "bucket_id", "name", "owner", "created_at", "updated_at", "last_accessed_at", "metadata", "version", "owner_id", "user_metadata") FROM stdin;
\.


--
-- Data for Name: s3_multipart_uploads; Type: TABLE DATA; Schema: storage; Owner: supabase_storage_admin
--

COPY "storage"."s3_multipart_uploads" ("id", "in_progress_size", "upload_signature", "bucket_id", "key", "version", "owner_id", "created_at", "user_metadata", "metadata") FROM stdin;
\.


--
-- Data for Name: s3_multipart_uploads_parts; Type: TABLE DATA; Schema: storage; Owner: supabase_storage_admin
--

COPY "storage"."s3_multipart_uploads_parts" ("id", "upload_id", "size", "part_number", "bucket_id", "key", "etag", "owner_id", "version", "created_at") FROM stdin;
\.


--
-- Data for Name: vector_indexes; Type: TABLE DATA; Schema: storage; Owner: supabase_storage_admin
--

COPY "storage"."vector_indexes" ("id", "name", "bucket_id", "data_type", "dimension", "distance_metric", "metadata_configuration", "created_at", "updated_at") FROM stdin;
\.


--
-- Name: refresh_tokens_id_seq; Type: SEQUENCE SET; Schema: auth; Owner: supabase_auth_admin
--

SELECT pg_catalog.setval('"auth"."refresh_tokens_id_seq"', 1, false);


--
-- Name: access_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."access_requests_id_seq"', 1, false);


--
-- Name: accounting_charge_payments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."accounting_charge_payments_id_seq"', 1, true);


--
-- Name: accounting_charges_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."accounting_charges_id_seq"', 2, true);


--
-- Name: admission_applications_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."admission_applications_id_seq"', 46, true);


--
-- Name: admission_assessments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."admission_assessments_id_seq"', 11, true);


--
-- Name: admission_documents_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."admission_documents_id_seq"', 225, true);


--
-- Name: admission_payments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."admission_payments_id_seq"', 10, true);


--
-- Name: announcements_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."announcements_id_seq"', 3, true);


--
-- Name: audit_logs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."audit_logs_id_seq"', 465, true);


--
-- Name: canteen_accounts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."canteen_accounts_id_seq"', 1, true);


--
-- Name: canteen_adjustment_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."canteen_adjustment_requests_id_seq"', 1, true);


--
-- Name: canteen_transactions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."canteen_transactions_id_seq"', 3, true);


--
-- Name: capabilities_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."capabilities_id_seq"', 21, true);


--
-- Name: cashier_drawer_sessions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."cashier_drawer_sessions_id_seq"', 1, true);


--
-- Name: clearance_escalations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."clearance_escalations_id_seq"', 1, false);


--
-- Name: data_correction_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."data_correction_requests_id_seq"', 1, true);


--
-- Name: document_reminders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."document_reminders_id_seq"', 1, false);


--
-- Name: document_request_events_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."document_request_events_id_seq"', 20, true);


--
-- Name: document_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."document_requests_id_seq"', 9, true);


--
-- Name: document_requirements_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."document_requirements_id_seq"', 4, true);


--
-- Name: enrollment_candidates_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."enrollment_candidates_id_seq"', 3, true);


--
-- Name: enrollment_periods_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."enrollment_periods_id_seq"', 3, true);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."failed_jobs_id_seq"', 1, false);


--
-- Name: fee_settings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."fee_settings_id_seq"', 1, false);


--
-- Name: grade_level_settings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."grade_level_settings_id_seq"', 1, false);


--
-- Name: guidance_cases_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."guidance_cases_id_seq"', 1, false);


--
-- Name: guidance_requirements_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."guidance_requirements_id_seq"', 1, true);


--
-- Name: guidance_sessions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."guidance_sessions_id_seq"', 1, true);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."jobs_id_seq"', 1, false);


--
-- Name: learner_imports_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."learner_imports_id_seq"', 25, true);


--
-- Name: library_accountabilities_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."library_accountabilities_id_seq"', 1, true);


--
-- Name: library_loans_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."library_loans_id_seq"', 1, true);


--
-- Name: library_materials_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."library_materials_id_seq"', 1, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."migrations_id_seq"', 49, true);


--
-- Name: notification_settings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."notification_settings_id_seq"', 1, true);


--
-- Name: role_permissions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."role_permissions_id_seq"', 148, true);


--
-- Name: rollover_runs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."rollover_runs_id_seq"', 1, false);


--
-- Name: school_calendar_dates_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."school_calendar_dates_id_seq"', 5, true);


--
-- Name: school_head_assignments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."school_head_assignments_id_seq"', 1, false);


--
-- Name: school_profiles_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."school_profiles_id_seq"', 1, true);


--
-- Name: school_record_events_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."school_record_events_id_seq"', 10, true);


--
-- Name: school_record_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."school_record_requests_id_seq"', 9, true);


--
-- Name: school_years_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."school_years_id_seq"', 2, true);


--
-- Name: section_transfer_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."section_transfer_requests_id_seq"', 1, true);


--
-- Name: sections_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."sections_id_seq"', 16, true);


--
-- Name: security_incident_events_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."security_incident_events_id_seq"', 4, true);


--
-- Name: security_incidents_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."security_incidents_id_seq"', 3, true);


--
-- Name: security_policies_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."security_policies_id_seq"', 1, true);


--
-- Name: student_academic_records_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_academic_records_id_seq"', 46, true);


--
-- Name: student_assessment_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_assessment_items_id_seq"', 13, true);


--
-- Name: student_assessments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_assessments_id_seq"', 6, true);


--
-- Name: student_clearances_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_clearances_id_seq"', 28, true);


--
-- Name: student_payment_allocations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_payment_allocations_id_seq"', 4, true);


--
-- Name: student_payments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_payments_id_seq"', 3, true);


--
-- Name: student_report_cards_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_report_cards_id_seq"', 33, true);


--
-- Name: student_withdrawals_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."student_withdrawals_id_seq"', 2, true);


--
-- Name: students_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."students_id_seq"', 61, true);


--
-- Name: system_backups_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."system_backups_id_seq"', 1, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('"public"."users_id_seq"', 36, true);


--
-- PostgreSQL database dump complete
--

-- \unrestrict pGWPdbTH1k9nTLRUtRuZviCrlGW8qYiWFE11zBaHM0SW4bCdTeFMdaDAcW6AZts

RESET ALL;
