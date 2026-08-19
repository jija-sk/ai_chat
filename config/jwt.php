<?php

return [

    // 算法类型 HS256、HS384、HS512、RS256、RS384、RS512、ES256、ES384、Ed25519
    'algorithms' => 'HS256',
    // access令牌秘钥
    'access_secret_key' => '2022d3d3LmJq',
    // access令牌过期时间，单位：秒。默认 2 小时=7200  TODO 调试期间 12小时=43200
    'access_exp' => 7200,
    // refresh令牌秘钥
    'refresh_secret_key' => '2022KTxigxc9o50c',
    // refresh令牌过期时间，单位：秒。默认 7 天
    'refresh_exp' => 604800,
    // refresh 令牌是否禁用，默认不禁用 false
    'refresh_disable' => false,
    // 令牌签发者
    'iss' => 'jack',
    // 某个时间点后才能访问，单位秒。（如：30 表示当前时间30秒后才能使用）
    'nbf' => 60,
    // 时钟偏差冗余时间，单位秒。建议这个余地应该不大于几分钟。
    'leeway' => 60,
    // 单设备登录
    'is_single_device' => true,
    // 缓存令牌时间，单位：秒。默认 7 天
    'cache_token_ttl' => 604800,
    // 缓存令牌前缀
    'cache_token_pre' => 'JWT:TOKEN:ADMIN:',
    // 用户信息模型
    'user_model' => function ($uuid) {

    },

    /**
     * access令牌私钥
     */
    'access_private_key' => <<<EOD
-----BEGIN RSA PRIVATE KEY-----
MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQCrgcnsEVVgHJXq
73+XHYEFNyC/HTaf+wTOoMtTKRZc7nnnUzDdjw+yWhhMCZW31ZmNywuMklShBklW
9fx0RAJZ6QeLRd93hFRYgC1blfX211NX+4gP19vV2+ySRIlHXSstMc1lVujcJvvl
x6vchSSFIGFAx+UId0JuhKDAEpClGrjQp1TM51+BhM7pEXV4C64u6j92Q+90cDto
iCyaDysLAs8E8kQkX8a//TPWX7mC97UJILVTZfLBFjKukZGBzg86RuI8Czl4nexN
0r/QM/EBlEYYVwpmATZNGQwRRki1ihgfhNbs66ptqiMez5b0NSkZMdKC1KqF/dVr
qV9yjkI9AgMBAAECggEAIrRlNTk+su+l4H/tLBmCyZjhrfqN2qqTSvKboizOwyhY
j5g0a6juzrLPdtd7rdLxuxEKubvElz7r6UZmeupmJWZzqdmOQiOLY8swInfCaVwi
F8wkuLv/1pMlmGV49/Fg8sjAnNCM1zumPlV8r+dbP/sQ4uhwLpnfXfjFhIhdL6NX
F8AyjaGkPN2icd/vSwgn44lFYus+ml3+IlVnPxRmePtOepHZGqMgdJHn0coLaLcG
1eEpce3M5nhH6vO9RjVxBEN50cWVyInjDUkKwehKfZld2PbZIJjLTPPokLn+Mw2Z
FSr2cUwNl0ss0iKL+lpivBQgOklQhq/ylJG/vNe/CwKBgQDhy7UgtLbHZRFhqUQd
jwok68xTdFIp1euFQQVLhsILCFgJKJN74L7VrXBQPuJhbHu93pyyxH5iRGRSXTuz
DDd8EXvQLaxoyMTuDbDztTzM0QzaMbr98ct67XdzDkAd4R6VrdgSGG1CuPSvbQS1
hAyziMKim9xJFHbdu6wbBl45vwKBgQDCcvujJODhfsJMAe9kdVtSE/a6BCb2tQZn
ywji0p7RjTTdZRCxuh8wJP0EuSsHK4vQJ41z+iSnu8lVMHUqgikbbpZFwdJ70vpF
ggY/6TfSRnEY8fTfzgrl+QRMeAZGYCzYnKn8qW+wHj+PaLhCfaxo+BIPB3o0Iw6V
Jl1gP1+rAwKBgBWoQlFGxBlP+mDRqXTkWWa9LzX5/D+DAzoeyHE8FbSVMkx+ldbV
8bfxEMrBnVkW3K+TgJgs/KpUQQMdajJ8Q34k9yk6mETcrPbgXU6i3ZgPnRn4lyTw
YkICMOjaPxAenZ5htE3YBfLWZrHE1STL66P0xCZwqKphyhzueU2GSNdlAoGBAI23
Z5abhhpSXCExN9wrfAbx7dvcstkTTjvPSgamIoHvPBwvUF93mstn6c/LdIShRCDM
8tcX9CcbQb0IuBvnCTao/nSQsmr0dNq7zPo/ayOhm0Pm8+U5MdAyEOP6hfg8l/K3
G1y90Fy3bvOCCujK1yEZy2+Qr4vYEQS7FUrUZVEpAoGAfBHkWUhK7Z8SyTQToBCC
GXQs8YkWJnSolBZQZLx6+oJXWEIYY9Y+RTjpPdlhqWca3f1IrRPdwKSV+AK5kr1v
KCjG3ndL/R427VsO7DVPtNunU43iMqpCN2mKBe1cApvZ3ODeS4HLp/riFo6zVNJb
0PJ0Yta+sjeS+o61mwPpi2k=
-----END RSA PRIVATE KEY-----
EOD,

    /**
     * access令牌公钥
     */
    'access_public_key' => <<<EOD
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAq4HJ7BFVYByV6u9/lx2B
BTcgvx02n/sEzqDLUykWXO5551Mw3Y8PsloYTAmVt9WZjcsLjJJUoQZJVvX8dEQC
WekHi0Xfd4RUWIAtW5X19tdTV/uID9fb1dvskkSJR10rLTHNZVbo3Cb75cer3IUk
hSBhQMflCHdCboSgwBKQpRq40KdUzOdfgYTO6RF1eAuuLuo/dkPvdHA7aIgsmg8r
CwLPBPJEJF/Gv/0z1l+5gve1CSC1U2XywRYyrpGRgc4POkbiPAs5eJ3sTdK/0DPx
AZRGGFcKZgE2TRkMEUZItYoYH4TW7OuqbaojHs+W9DUpGTHSgtSqhf3Va6lfco5C
PQIDAQAB
-----END PUBLIC KEY-----
EOD,

    /**
     * refresh令牌私钥
     */
    'refresh_private_key' => <<<EOD
-----BEGIN RSA PRIVATE KEY-----
MIIEvwIBADANBgkqhkiG9w0BAQEFAASCBKkwggSlAgEAAoIBAQClflUGd0Ygj4ac
nLcRT3Q0fzbj5sHuF0Frx5TdeyFuajzAiIy6dOhOIPUTcAi59FU13DEAP4+ZvXmP
XpfCuBsjayGBlCg18bdnpzWLle5pXNqckyqU8PEOl8MIv6KuO7O/yiy8Ix04AfG6
bydCZL5oEyxZRCkvMrXVUosgFM8KsT6zeggUfEKpnT+zkBPJHJGZYj55ImRkItQc
hIqGJwQstHii+13IG++RpoAWsUQBfbfop8L1mtcJ6NcqleMzTKlMI5OfROpeRCvd
G6aQ6RU852RCIywQ5fQZqC819QNCT05vC5rqUrarLdGfP8taWbneDLTyMjjSXZwv
Qu0bVel/AgMBAAECggEABP7/3R6bsN70XuUCR9UAupb+lrnAMApmsLTJQzh05Wry
o5NbwENIQhePnoMa2FZOfj5EAnBoyujj8xaVeUzqkNKqo8lPv3UpJslu/eRMWsTx
Wpm8xttRQ7IEMs7qP91Qi2E0oYdj2e2BGTJC2qfE8cpmY9mBbsnWoHaJ+bF3IKj1
sYItbZ1kBQBcTgykqech7j6yxRmHmmh9exdz0MbHduMyFmc2RiCP8gnuvK5TRJN4
XM7aVjlntY/2nJYvEpaMP8OygvVF2wTyrCE9+/3067AgpyyzYd1U9en2fW+Boqvc
VmF86+kXu+kQ6OKZDCNctXAKS/pFi+c5Fup5w1yIlQKBgQDi37WsyXNkFJGQozGO
Ef5JdnRvSiI7wgTdx3jcFDEYbphAs1tCsE/63yEq9LlNQm1LKLOi0Rqjly/xRnOi
GmP7fqXQZevEPqVn0p7CWZTZ3S84cvAd6IGguNU17yR8WGqvMhpK6PX/G8Gm4bu2
TFVvsyiVVXMb5wN1WnT0kxe40wKBgQC6vVWbLKa1g7kHMNpi98aC9eJbNfLvQaTd
3eKcn9FFpdQmpklkFxsyyruTjJQlNeECzq0iyP11w+SLgU46AqNYsA/PLC2iCtBM
NwJofPLw9JPVNS2tn6mjHa4cGI7JhujTexKoARn/Tp+fhZ46Wn+efdz6BZvqXprI
jU7BoHchJQKBgQC/2siqtq0DHDXA55CXgPXWL/rkxf9PI5Kz7eRx0A14iMXuKP5q
1ei80QYealdtU1hTb7cBX+00HD0pvxc4JTMZ0Y7tPdNz4DpGIyGoXtL2rgoppWET
GbTNMqDy/CmRkb+eKjN716d3tYQ82LXBwqmZTRtrtZgjJ2eQTQ+MZ/tuiwKBgQCL
XO3chvBLmuilkzIIlj4SUosB4ztQj78IzaVnmmZGAkJYLdWr2wqzV1WyAkI1mwY4
YCIaScHO98lCy9ejt4BMmejShnfv7P4TQyKK9GUiqoUBo1RZtUSWtXnRAgreH872
tWzw8RGD1huOo9u4VP3VPL2D4lfAC6accckK/ESr+QKBgQDRamgpAlM9jcl1YaFI
VWv1C4PCwdz/PQWdeH2gY8f4ixuK2JJjuaOhVyzMPieRgSeazFIshjAU/K69jtRd
hgL6Q77o6FPKDTWb+g7hB0f3XvX2xbkepFRDA83pdKsX+QYHSgKUn+nE1uG5Z2Nb
/mvh6Atmqptdtwqr7TGP0j/z1A==
-----END RSA PRIVATE KEY-----
EOD,

    /**
     * refresh令牌公钥
     */
    'refresh_public_key' => <<<EOD
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEApX5VBndGII+GnJy3EU90
NH824+bB7hdBa8eU3Xshbmo8wIiMunToTiD1E3AIufRVNdwxAD+Pmb15j16Xwrgb
I2shgZQoNfG3Z6c1i5XuaVzanJMqlPDxDpfDCL+irjuzv8osvCMdOAHxum8nQmS+
aBMsWUQpLzK11VKLIBTPCrE+s3oIFHxCqZ0/s5ATyRyRmWI+eSJkZCLUHISKhicE
LLR4ovtdyBvvkaaAFrFEAX236KfC9ZrXCejXKpXjM0ypTCOTn0TqXkQr3RumkOkV
POdkQiMsEOX0GagvNfUDQk9Obwua6lK2qy3Rnz/LWlm53gy08jI40l2cL0LtG1Xp
fwIDAQAB
-----END PUBLIC KEY-----
EOD,
];
