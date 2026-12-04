-- Datos de prueba (roles, menú por rol y cuentas demo). Contraseñas en el README.
-- Generado con: pg_dump --data-only --inserts (tras php artisan db:seed)

-- PostgreSQL database dump
-- Dumped from database version 17.12
-- Dumped by pg_dump version 17.12
INSERT INTO public.persons VALUES (1, 'Ana María', 'Torres Vega', '0912345678', '1985-03-14', '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05', NULL);
INSERT INTO public.persons VALUES (2, 'Luis Fernando', 'Ortega Paz', '0102345678', '1980-07-02', '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05', NULL);
INSERT INTO public.persons VALUES (3, 'Juan Alberto', 'Piguave Loor', '1203574901', '1990-05-20', '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05', NULL);
INSERT INTO public.persons VALUES (4, 'Juana Andrea', 'Piguave Lopez', '1203574902', '1992-11-08', '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.persons VALUES (5, 'Carlos Eduardo', 'Mendoza Ruiz', '0923456781', '1995-01-30', '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.persons VALUES (6, 'María José', 'Castro Díaz', '1712345678', '1988-09-12', '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.persons VALUES (7, 'Pedro Pablo', 'Vera Mora', '1309876543', NULL, '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.role_options VALUES (1, 'Bienvenida', '/welcome', 'home', 10, '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05');
INSERT INTO public.role_options VALUES (2, 'Dashboard', '/dashboard', 'chart', 20, '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05');
INSERT INTO public.role_options VALUES (3, 'Usuarios', '/users', 'users', 30, '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05');
INSERT INTO public.role_options VALUES (4, 'Carga masiva', '/users/import', 'upload', 40, '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05');
INSERT INTO public.role_options VALUES (5, 'Mi perfil', '/profile', 'user', 50, '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05');
INSERT INTO public.roles VALUES (1, 'ADMIN', 'Administrador: gestiona usuarios comunes', '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05');
INSERT INTO public.roles VALUES (2, 'USER', 'Usuario común', '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05');
INSERT INTO public.role_role_option VALUES (1, 1);
INSERT INTO public.role_role_option VALUES (2, 1);
INSERT INTO public.role_role_option VALUES (1, 2);
INSERT INTO public.role_role_option VALUES (1, 3);
INSERT INTO public.role_role_option VALUES (1, 4);
INSERT INTO public.role_role_option VALUES (1, 5);
INSERT INTO public.role_role_option VALUES (2, 5);
INSERT INTO public.users VALUES (1, 1, 'Admin2026', 'atorresv@mail.com', '$2y$12$G1dsQhBYTNNNBwSmI3LjiuxSK183A8Pim7rWHeJOS63.4A0/ynSBi', 'ACTIVE', 0, NULL, '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05', NULL);
INSERT INTO public.users VALUES (2, 2, 'Admin2027', 'lortegap@mail.com', '$2y$12$X.UFCpQgiud3ZBq3NjMFb.o8W/qKlwagCDaMCTnHpwPAZGaANK4ma', 'ACTIVE', 0, NULL, '2026-12-04 14:25:06-05', '2026-12-04 14:25:06-05', NULL);
INSERT INTO public.users VALUES (3, 3, 'JPiguave01', 'jpiguavel@mail.com', '$2y$12$/pDj9q142GTiVXmruuO9b.PWzXiHbkXaocbHXaNdWeup.cXE7Z6IG', 'ACTIVE', 0, NULL, '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.users VALUES (4, 4, 'JPiguave02', 'jpiguavel1@mail.com', '$2y$12$znoWl2gq./inwyW/qAkNdObMgAxuCMVcx.eAXGu2nn1pbcFCMv6ti', 'ACTIVE', 0, NULL, '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.users VALUES (5, 5, 'CMendoza01', 'cmendozar@mail.com', '$2y$12$GFZtGij7GECtgKrRBuG5u.HR0iDbnb0D7udGreOppQJfTWBbTEVje', 'ACTIVE', 0, NULL, '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.users VALUES (6, 6, 'MCastro01', 'mcastrod@mail.com', '$2y$12$TJUQZ8c9wvDBFWy0FqU6s./Nsbdq.lPPXJNsBqtJdM2.4K9bCGTsC', 'BLOCKED', 3, NULL, '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.users VALUES (7, 7, 'PVera2024', 'pveram@mail.com', '$2y$12$3qfXhEJ.F4nnkjcEifET7./9CCkvVdacIAcgHdEwGzvY2YG8Yu1RS', 'INACTIVE', 0, NULL, '2026-12-04 14:25:07-05', '2026-12-04 14:25:07-05', NULL);
INSERT INTO public.role_user VALUES (1, 1);
INSERT INTO public.role_user VALUES (1, 2);
INSERT INTO public.role_user VALUES (2, 3);
INSERT INTO public.role_user VALUES (2, 4);
INSERT INTO public.role_user VALUES (2, 5);
INSERT INTO public.role_user VALUES (2, 6);
INSERT INTO public.role_user VALUES (2, 7);
SELECT pg_catalog.setval('public.persons_id_seq', 7, true);
SELECT pg_catalog.setval('public.role_options_id_seq', 5, true);
SELECT pg_catalog.setval('public.roles_id_seq', 2, true);
SELECT pg_catalog.setval('public.users_id_seq', 7, true);
-- PostgreSQL database dump complete
