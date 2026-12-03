# Dolibarr module package builder

Use this directory to assemble the ExtDirect module into a package that can be
installed in Dolibarr.

## Build checklist

1. Copy the module's distributable files into a staging directory, preserving
	the module's expected directory structure.
2. Exclude development files, temporary output, local configuration, and
	secrets.
3. Package the staged module directory in the archive format required by
	your Dolibarr installation process.
4. Test extraction, installation, and activation in a non-production Dolibarr
	instance before distributing the package.

Ensure the final archive contains the module itself at its root, rather than
an extra enclosing project directory.
