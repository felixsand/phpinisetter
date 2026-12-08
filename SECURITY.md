# Security policy

Use the current supported release and a security-patched version of PHP. The 1.x series relies on obsolete dependencies and is not recommended for new installations.

Report suspected vulnerabilities privately through the repository's [Security page](https://github.com/felixsand/phpinisetter/security), if private vulnerability reporting is enabled, or contact the maintainer privately. Include the affected version, a minimal reproduction, impact and environment. Do not post exploit details in public issues before coordinated disclosure.

PhpIniSetter is a trusted administrative utility. A caller who can set arbitrary PHP directives or choose arbitrary writable paths is already highly privileged. It is not designed to authorize untrusted users, enforce an allowlist of safe PHP settings, or defend against an attacker who controls the target directories. See the README for operational limitations.
