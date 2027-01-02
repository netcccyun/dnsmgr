/**
 * Passkeys（WebAuthn）浏览器端封装，返回的 Promise 在失败时携带可直接展示的 message
 */
var Passkey = (function () {
    function toBuffer(str) {
        str = str.replace(/-/g, '+').replace(/_/g, '/');
        while (str.length % 4) str += '=';
        var bin = atob(str);
        var bytes = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
        return bytes.buffer;
    }

    function toBase64url(buffer) {
        var bytes = new Uint8Array(buffer);
        var bin = '';
        for (var i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
        return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    function request(url, data) {
        return new Promise(function (resolve, reject) {
            $.ajax({
                type: 'POST',
                url: url,
                data: data,
                dataType: 'json',
                success: function (res) {
                    if (res.code == 0) {
                        resolve(res.data);
                    } else {
                        reject(new Error(res.msg || '操作失败'));
                    }
                },
                error: function (xhr) {
                    reject(new Error(xhr.responseJSON && xhr.responseJSON.msg || '服务器错误'));
                }
            });
        });
    }

    // 将浏览器抛出的 DOMException 转换为中文提示
    function translate(err) {
        var messages = {
            NotAllowedError: '操作已取消或超时',
            InvalidStateError: '该设备已绑定过Passkey，无需重复绑定',
            NotSupportedError: '当前设备不支持Passkeys',
            ConstraintError: '当前设备不支持Passkeys所需的用户验证',
            SecurityError: '当前域名不支持使用Passkeys，请使用域名通过HTTPS访问'
        };
        throw new Error(messages[err.name] || err.message || '操作失败');
    }

    function checkSupport() {
        if (window.isSecureContext === false) {
            return Promise.reject(new Error('Passkeys需要通过HTTPS访问才能使用'));
        }
        if (!window.PublicKeyCredential || !navigator.credentials) {
            return Promise.reject(new Error('当前浏览器不支持Passkeys'));
        }
        return Promise.resolve();
    }

    return {
        register: function (password) {
            return checkSupport().then(function () {
                return request('/passkey/options', {password: password});
            }).then(function (options) {
                options.challenge = toBuffer(options.challenge);
                options.user.id = toBuffer(options.user.id);
                options.excludeCredentials.forEach(function (item) {
                    item.id = toBuffer(item.id);
                });
                return navigator.credentials.create({publicKey: options}).catch(translate);
            }).then(function (credential) {
                return request('/passkey/bind', {
                    clientDataJSON: toBase64url(credential.response.clientDataJSON),
                    attestationObject: toBase64url(credential.response.attestationObject)
                });
            });
        },
        login: function () {
            return checkSupport().then(function () {
                return request('/auth/passkey/options', {});
            }).then(function (options) {
                options.challenge = toBuffer(options.challenge);
                return navigator.credentials.get({publicKey: options}).catch(translate);
            }).then(function (credential) {
                var response = credential.response;
                return request('/auth/passkey/login', {
                    id: toBase64url(credential.rawId),
                    clientDataJSON: toBase64url(response.clientDataJSON),
                    authenticatorData: toBase64url(response.authenticatorData),
                    signature: toBase64url(response.signature),
                    userHandle: response.userHandle ? toBase64url(response.userHandle) : ''
                });
            });
        },
        remove: function (id) {
            return request('/passkey/delete', {id: id});
        }
    };
})();
