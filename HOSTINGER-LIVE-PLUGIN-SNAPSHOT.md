# Hostinger Live Plugin Snapshot

Checkpoint of the plugin code actually deployed on the production site, taken
before any access-control remediation work. The live Hostinger plugin is the
source of truth for this snapshot; no older local copy, ZIP, or
`client-portal-backup-*` directory was used.

- Snapshot taken (UTC+08:00, CST): 2026-11-27 21:53 – 22:05
- Production hostname: theenterprise1979.news
- Verified source path: `/home/u213726164/domains/theenterprise1979.news/public_html/wp-content/plugins/client-portal`
- Plugin name / version: Enterprise1979 Publisher Portal — 3.9.9 (plugin header `Version:` and `CP_VERSION`)
- Destination path in this repository: `client-portal/`
- Files: 91
- Directories: 8 (plugin root plus 7)
- Total file bytes: 42,660,069
- Symlinks / special files: none
- Nested `.git` directories: none

## Integrity verification

Method: `sha256sum` over every regular file in path-sorted order, run on the
Hostinger server with read-only commands only, then repeated on the local
staging copy and on the staged Git index blobs.

Result: 91 / 91 files matched between the live source, the local staging copy,
and the committed content. The full live SHA-256 inventory is listed at the end
of this file.

## Line endings

The deployed files use CRLF line endings on 41 files (mixed with LF on others).
This branch stores the raw live bytes so the snapshot is byte-for-byte
restorable. The repository sets `core.autocrlf=true`, so a normal `git add`
would normalize those files to LF — that is why `git diff --check` on this
branch reports CRLF as trailing whitespace. That is a line-ending artifact of
the byte-exact copy, not a content defect.

After line-ending normalization, the plugin content in this snapshot is
identical to the committed `main` tree, i.e. release 3.9.9 was already fully
committed before this checkpoint.

## Repository visibility note

`TheEXpediater/publisher_site` is a **public** repository. The checkpoint was
pushed only after the repository owner explicitly approved proceeding despite
the public visibility, and because the same plugin content was already public
on `main`.

## Scope

Included: the active `client-portal` plugin directory only.

Excluded (outside the active plugin scope, deliberately not copied):
`client-portal-backup-2026*` directories, the rest of `wp-content/plugins`,
`wp-config.php`, `wp-content/uploads`, database dumps, and server logs.

## Production safety

Read-only source copy; no production files or database records were changed.
No WordPress files, options, users, or posts were modified, and no deployment
was performed.

## SHA-256 inventory (live Hostinger bytes, path-sorted)

```text
8ba73c60a6eaa5740cb343236e8cc8bfbdb8d344f8897c051ebc592bab63a1c5  ./assets/css/article-builder.css
01bc38f4538b98d40a6f9f372aeb057ab636b4287f1213cef0a971cbcef1d26a  ./assets/css/category-menu-editor.css
df5167ffaa54d1ef1694f2d07604479dd014a987b9c9f18213ed672de22c791c  ./assets/css/custom-login.css
19de535ca3faf5fdd58cc4557b65a5d682572cac326ac7a89c3567b960e89fee  ./assets/css/dashboard.css
96ead1f2df6d2bf8b506ed95ba43e44fa28c80e601b0e3b490ebb653b9b8f757  ./assets/css/frontend.css
def5a741934257d89f88a458c42e3dbee1de1c794c96fd41725d79e6151b99d5  ./assets/css/frontend-navigation.css
10eef1dcf9a36db641fab367f768786dd014f393d9b8ef3d6afb06efab5da7de  ./assets/css/frontend-pages.css
dc601b6031ee7cb19dd2ecc1d28f4f36f05bd41cb736c97a0970febcb662cce8  ./assets/css/login.css
a5502198ae31d7e866b239ea5c7009a11965a8255a6daac714228d5864c5fba4  ./assets/css/page-builder.css
91fa23bfbb373af3126f161e438cb82f43ddf72e97e11f85da620a10f210d9a4  ./assets/css/page-manager.css
38a27a4db9833d8e3d09406b05e5655c9eb4b1445408ecc812e9cf66dff6e153  ./assets/css/style.css
c41c5c0bfa8292cc174c7a091b54f36b0bebfab6c3a5592fbdfa7c5ad6a49c32  ./assets/images/category-hero-editorial.webp
8f8108403a478ece98e0e68aa18ddade7a631c8a6409dc1a7971bb57379d4024  ./assets/images/staff/alexa-g-soriano.svg
b28d05d4a73f8cd982dec2a7ea6a757c95798993dafcdeeb17d2620bce1860bb  ./assets/images/staff/allison-louise-t-dulatre.svg
fc5cf9199cf7a3d92e250afb9168150cfa1b657de6da920e95f0b1f5d87500ad  ./assets/images/staff/angel-bethany-t-timbol.svg
806928c9e2fd828938a738213ba01e1b0323d1c28143e9d0f1136c4f142957b7  ./assets/images/staff/boris-sebastian-c-lontabo.svg
116bb9f0d70cc97eb1164d5109aae7cd4ac348fa2c95146fa5688729cde15ef2  ./assets/images/staff/cyra-joyce-g-aguilar.svg
63f33c8712ac43f682da6120f51c68aa22c698ef5b9dd4f2a96d8ecde512dab5  ./assets/images/staff/eugene-p-lee.svg
f368ea1b5004f1684a08c0ecda2c2deed6e4c3283d6b197132519f7b5c8e9509  ./assets/images/staff/ferdina-faye-m-bacani.svg
2dba190b62912c0100d3e9a5a5d2358c154471fd9154430852883b0f3b7f6fa0  ./assets/images/staff/hydelyn-mae-c-de-roxas.svg
6713408bdbda617cfbe28faa9ae3d3533fe5ae2616ddf5c4e0aa2ffb0107d5e3  ./assets/images/staff/jan-nicole-a-mallari.svg
061edf00aaa1000ad058841ffbe6c49f54402ebbafb8c9a19484f40278ca7d9d  ./assets/images/staff/juliana-cloe-s-cosme.svg
965779d8f67b0b42ee229d6d225b4c5a4a8ac6ca7459e21806359572a945b997  ./assets/images/staff/keona-alexis-m-arceo.svg
e28bb71209cc8b54e384e151651ff05fba57bd3c30892aeee24296f281aacef3  ./assets/images/staff/kristine-charsi-t-lusanez.svg
8f790479cdace9d16e9fe99d3aba0d8db3e75a93b24043614e931e528885b34a  ./assets/images/staff/margareth-lois-r-moleno.svg
0f6a9f5e1d55009a5c7be77828d4fb19f2075ead8e136cbfbf9a1425543a8a11  ./assets/images/staff/marizz-o-estrella.svg
0b1ff8430a21f4e39f76919422f0522c4c3360490c48c0fd60fba98c60219eae  ./assets/images/staff/maryiel-n-jimenez.svg
49c9217ed53013ae37334e786fb8ef8979e44ed6d1a67c431f42b8bbe2543283  ./assets/images/staff/merella-jesmine-i-gumabon.svg
677a7a19eb0e3a294f01da4d1437b7d9963e8f2bfcf1c08cde5a0368c2717c45  ./assets/images/staff/mikaella-c-de-leon.svg
de0766d3f8a505b52a5d0dc55a14bae2f8973a0fa0fba1ff919baf46403ab637  ./assets/images/staff/pauleene-p-cabigting.svg
4f42f4c3c11f4fdddfea7e3a4a57ff583f145fc04ca3a1a51e56b5cb82ec63f7  ./assets/images/staff/paullete-irys-g-de-leon.svg
528b6859ccf3efe81ece78069126f7d5ccd7679505d396e58fd6b882881726c2  ./assets/images/staff/razel-iommi-q-tiongson.svg
e54caf19e21179906e63d7b0eb425bcab3d2941640b2d023151cbab919be4b20  ./assets/images/staff/rinka-akisha-m-muldong.svg
d4517332877d928b7a9eaaa30ce39c931b6090489dad3a3354cb083ef97e1027  ./assets/images/staff/samantha-c-ruelo.svg
b04793765c5224b919453fa7045fa39ec754ffbe723b7dd1ce336125599b770f  ./assets/images/staff/sean-naegel-v-beltran.svg
24dd675051a6708a42be4ec85f455e59d0626f2c9e6f7f5a6e52551d6c9e1c1b  ./assets/images/staff/shannon-beatriz-p-dela-vega.svg
b951c4661617fa0bacee409360423512ceaca7740af8ef927294473337586628  ./assets/images/staff/shelyca-franshane-m-simeon.svg
24504d0e170fa2aa03950feaaadb4d6e0640e64924542d398436e12df36c0800  ./assets/images/staff/yzabel-euri-o-enriquez.svg
a03df451358a5556b315ef0345a9fd76280e22e78170fea1b37c3449451bc005  ./assets/js/analytics.js
eec74c01946c444d3d50f1f764269581fe79c0bfaa11f9bcc4b6eb5876793dfc  ./assets/js/app.js
c4ee2dbe7afe4bc0dfaed7f893d5073ae05e3ffd8a787f6cc954e05d21dcd4ac  ./assets/js/article-builder.js
a5609526688ed69c7824e8a916c7e663c8afbbcb17e8b66f55808bc83c7a5871  ./assets/js/categories.js
c47c1e23be17dec8e395cd68705237deb02c04097b38314da43f257dfa1711eb  ./assets/js/custom-login.js
37cc7465490e0132fb2331efd8bc853fa3abff5e136acbb8f374cafe1bad3231  ./assets/js/dashboard.js
9137d865acc2a55bdefe3a1c3012715ff030c889e4bfc1b5126dd298b5015203  ./assets/js/frontend-layout.js
b474247dbfa06c1c5663b85d37fb0236d06bc6f693727c6c283351687a1e3db9  ./assets/js/frontend-navigation.js
9116892db4150da8322af98a11231cf4e597f79f6c85f876d21562343701507c  ./assets/js/page-builder.js
24f1143ffbe78603f228af7e7e68f7d4698d899bfe9764be6f9af2634c8e610a  ./assets/js/page-manager.js
185a1f5f2c74cd6000b12af0ddec83263889004a0ea3d3acaaab28e4ff5fd725  ./assets/js/users.js
2e3f14497bdf8e143a6388d3d85cf6e1cb1f8fb4117c427f474eef5828d9e1b4  ./client-portal.php
4c9d687d302c6fa3d350d6865b576adef81ce4888ba1755ae65a0ce844ded2d3  ./includes/activity-log.php
9b56aac2a719510df588b9ce4e56cc85922a9f2a2b331f45ce871b090e81eb2b  ./includes/analytics-google.php
e3272490390dddc6db56c31cf1b6425ee1f9fad9c5c99bf371a42ba2c434c2b5  ./includes/analytics.php
0479b19496b83ddba767b6ecd8f1a579a050c0e05d1852a2615909443d5767e2  ./includes/article-builder.php
fe05b3db5d332f7080d37255076d47003f652872564bf598c8ffd4960a451f0a  ./includes/article-renderer.php
aa8edb5b42759a248b015e628427426eea05ebaba7f28585e3ee7165a189398d  ./includes/articles.php
b7ed9499ca2d0e62e16caa3fac027e786d5624f0c295c18cf40985fdbe633314  ./includes/categories.php
6a8e06aaba75e9d97a28ea9a40e067bc20807a06ba56348cb351336a41ce4de1  ./includes/custom-login.php
008a824d87242f1fe2a5d9c39a974e3592013b1709744ec707275e534b88d8b4  ./includes/dashboard.php
65e0b01f9e076eaa24a2bf593fc77d02afb81fefc33c0b893f772a736ad1f9f4  ./includes/frontend-navigation.php
65c6ffda70d16a3f80734c7c7dd1e686dc346033d8f49a8268199a5f7d624948  ./includes/frontend-shortcodes.php
87d1dc0d7a14e2ce38d339f3ae0a6a0016ce6bde1a76ffec922fcc6f9cad4428  ./includes/helpers.php
4cd364854c77edf8af861898fcc61688681f6944723e88816073091ea0e14e1b  ./includes/login.php
53a2d36ae30ed5a56e13124bcd2fd604e4195a5902a4d2fb82dc35ba38b145a5  ./includes/login-rate-limit.php
7e2459bc62ac2eb21864015e225276e3fae0d3b4623ccd566165a18ad2883240  ./includes/menu.php
4ebeaf65d034fe3ff2e608e03ca5ec5b7b9592645c1d291c4d3b18d1e820bfa8  ./includes/nav-menu.php
2857202be9986d388812ad62cba8ff0a00f7e132612d1ef53aa99a345d5131c4  ./includes/page-builder.php
8a8042c3d01134444a9ca6ed1e2bf420349a4fd7f26faef88ef6d4ec37aff5cb  ./includes/page-seed.php
cfbde15a318592dd2d705042f501cca0f71d0ff0883aa98aec87cbde7f313667  ./includes/pages.php
ae260b80f21703dfca47d221bfeefcd2fa39e53cb4520e087eae17a77bb17140  ./includes/settings.php
0ceb0a9ff6630ba52a460ccbf95ee6ce033524c0477ff92e8e9fc4e4561f9264  ./includes/users.php
2f4e2546d242debe378b42e132b8612c8f95a2377884b8c91e7769e7082f2d52  ./README-PORTAL-LOCK.txt
e79508ef224ba654b5c7d0354efe6026ff57f5e92b04661c0f94a3f002ee2111  ./templates/analytics.php
4dfa15e9c561e54b4ae35d90e08761f1e8d365b3ea87463a00800a8c92993591  ./templates/article-builder.php
f256c9e5a455bf4a7086c9e70871afec2c7d02d3fe7d6f408a6c7457059a27f7  ./templates/article-create.php
c65d069f90f4308bee7322b6b4e0417fa46e0ff1859ef35bab8130c6f32cfac2  ./templates/article-edit.php
bc85be5208a06bcdfcf842b38c65c91701c2d548dda0923dfd72a5ea44f827ba  ./templates/articles.php
ef5701aec4f1a6b79980cc1933cb90605aea0125957633c7fa52aad193bd494e  ./templates/categories.php
0645af6edaf22f692224cf6bc9f2250276783dfc311282cdd4a765ca566211fa  ./templates/custom-login.php
012a859fdbc5a6c5690dae6bbd50677b233aa7f4a5b3e3fc81a3aa965ac33b6e  ./templates/dashboard.php
ab90d8f7989da33a031a4cbab94d18ec9704a875d1da46a17c48a7192522329e  ./templates/layout.php
6e95a157a2ae87777211cba0aa3138dcba157662238301ba5f0b6b2aa7f3a260  ./templates/login.php
729eb14716726754e15bbb447bc05640a73fe60f70c98cef860b8cf0bfaeed18  ./templates/lost-password.php
ac7b19f66d026782d5727d2e14c96278f5b8e00e9b94cd173afb288352542c03  ./templates/page-builder.php
f8b2ed5f27db7d954170b2312d4e33e4df202c54fbb2df373517f54ad9ba9e99  ./templates/page-create.php
b67116a08ca9f4635bad7c805ce83707424554b1f9888066edb843a9799760ad  ./templates/page-edit.php
9dc92e2c52328d9cef133c62270b51a7c9ddd3fb557bd8eb8fce36015d733cb8  ./templates/page-manager.php
5567e6ffdc35f3df481973132876ee3f5e21781130a6ccc23e5398b3990dc675  ./templates/settings.php
e82c5492a844e3bd472156fc86630539c1a3747aa2f05c69f0655134ac5a3ec0  ./templates/sidebar.php
948f42cae0e58b4404412b09fee98c7295fdf39d8d9ac8494fd8ceaf577f67b3  ./templates/topbar.php
199e6daf4cf0af5a1e294126f11961c3c86c2cea22c7144b44bc7f0232b589b4  ./templates/users.php
```
