# WordPress.org submission guide

## Current closeout status

See `.security-audit/08-pre-submission-closeout.md` for **READY TO SUBMIT / NOT READY**, ZIP path, and SHA-256.

## Blockers that still need the owner

1. WordPress.org **Contributors** username (profile slug — not company/GitHub org guess)
2. Public **Terms** and **Privacy** URLs that actually contain Wenova Link / WENOVA CO., LTD. legal text
3. Optional but recommended: one controlled **live SMS** confirmation (Token entered only in the test WP Settings UI)

## Build ZIP

```bash
./scripts/build.sh
shasum -a 256 dist/wenova-link.zip | tee dist/wenova-link.zip.sha256
```

## After approval (SVN)

1. Check out the assigned SVN repo from the approval email
2. Put plugin files in `trunk/` (readme.txt + main PHP at trunk root)
3. Set `Stable tag` to the release version (never `trunk`)
4. Copy to `tags/x.y.z/`
5. Commit
