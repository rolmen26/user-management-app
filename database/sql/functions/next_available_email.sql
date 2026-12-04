-- ---------------------------------------------------------------------------
-- next_available_email(p_local_part, p_domain)
--
-- Devuelve el primer correo libre para la parte local generada a partir del
-- nombre (jpiguavel -> jpiguavel@mail.com, jpiguavel1@mail.com, ...).
--
-- Concurrencia: toma un advisory lock transaccional por parte local, de modo
-- que dos transacciones que generan el mismo correo se serializan; la segunda
-- espera a que la primera confirme (y ya ve su fila) antes de calcular.
-- Por eso DEBE llamarse dentro de la misma transacción que inserta el usuario.
-- El índice único users_email_unique es la última barrera ante cualquier fallo.
--
-- La parte local llega normalizada por el dominio ([a-z]+), así que no puede
-- inyectar metacaracteres en la expresión regular.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION next_available_email(p_local_part text, p_domain text)
RETURNS text
LANGUAGE plpgsql
AS $$
DECLARE
    v_local  text := lower(p_local_part);
    v_domain text := lower(p_domain);
    v_max    integer;
BEGIN
    IF v_local !~ '^[a-z]+$' THEN
        RAISE EXCEPTION 'Parte local de correo inválida: %', p_local_part
            USING ERRCODE = '22023';
    END IF;

    PERFORM pg_advisory_xact_lock(hashtext('user-email:' || v_local || '@' || v_domain));

    -- Los correos se guardan siempre en minúsculas (usa el índice único de email).
    IF NOT EXISTS (SELECT 1 FROM users WHERE email = v_local || '@' || v_domain) THEN
        RETURN v_local || '@' || v_domain;
    END IF;

    SELECT COALESCE(MAX((regexp_match(email, '^' || v_local || '([0-9]+)@'))[1]::integer), 0)
      INTO v_max
      FROM users
     WHERE email LIKE v_local || '%@' || v_domain;

    RETURN v_local || (v_max + 1)::text || '@' || v_domain;
END;
$$;
