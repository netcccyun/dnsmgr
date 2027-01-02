<?php

namespace app\lib;

use think\facade\Db;

class DeployHelper
{
    public static $deploy_config = [
        'btpanel' => [
            'name' => '宝塔面板',
            'class' => 1,
            'icon' => 'bt.png',
            'desc' => '支持部署到宝塔Linux面板&aaPanel搭建的站点',
            'note' => null,
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '宝塔面板地址',
                    'note' => '填写规则如：http://192.168.1.100:8888 ，不要带其他后缀',
                    'required' => true,
                ],
                'key' => [
                    'name' => '接口密钥',
                    'type' => 'input',
                    'placeholder' => '宝塔面板设置->面板设置->API接口',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => '网站的证书',
                        '3' => 'Docker网站的证书',
                        '2' => '邮局域名的证书',
                        '1' => '面板本身的证书',
                        '4' => '反向代理的证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'sites' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站名称，每行一个',
                    'note' => 'PHP项目和反代项目填写创建时绑定的第一个域名，Java/Node/Go等其他项目填写项目名称，邮局和IIS站点填写绑定的域名',
                    'show' => 'type==0||type==2||type==3||type==4',
                    'required' => true,
                ],
            ],
        ],
        'btwin' => [
            'name' => '宝塔Win极速版',
            'class' => 1,
            'icon' => 'bt.png',
            'desc' => '支持部署到宝塔Windows面板极速版',
            'note' => null,
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '宝塔面板地址',
                    'note' => '填写规则如：http://192.168.1.100:8888 ，不要带其他后缀',
                    'required' => true,
                ],
                'key' => [
                    'name' => '接口密钥',
                    'type' => 'input',
                    'placeholder' => '宝塔面板设置->面板设置->API接口',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => '网站的证书',
                        '1' => '面板本身的证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'sites' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站名称，每行一个',
                    'note' => '',
                    'show' => 'type==0',
                    'required' => true,
                ],
                'is_iis' => [
                    'name' => '是否IIS站点',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'show' => 'type==0',
                    'value' => '0'
                ],
            ],
        ],
        'kangle' => [
            'name' => 'Kangle用户',
            'class' => 1,
            'icon' => 'host.png',
            'desc' => '支持虚拟主机与CDN站点',
            'note' => '以上登录信息为Easypanel用户面板的，非管理员面板。如选网站密码认证类型，则用户面板登录不能开启验证码。',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'Easypanel面板地址',
                    'note' => '填写规则如：http://192.168.1.100:3312 ，不要带其他后缀',
                    'required' => true,
                ],
                'auth' => [
                    'name' => '认证方式',
                    'type' => 'radio',
                    'options' => [
                        '0' => '网站密码',
                        '1' => '面板安全码',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'username' => [
                    'name' => '网站用户名',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'password' => [
                    'name' => '网站密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'auth==0',
                    'required' => true,
                ],
                'skey' => [
                    'name' => '面板安全码',
                    'type' => 'input',
                    'placeholder' => '管理员面板->服务器设置->面板通信安全码',
                    'show' => 'auth==1',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => '网站SSL证书',
                        '1' => '单域名SSL证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'domains' => [
                    'name' => '域名列表',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'type==1',
                    'required' => true,
                ],
            ],
        ],
        'kangleadmin' => [
            'name' => 'Kangle管理员',
            'class' => 1,
            'icon' => 'host.png',
            'desc' => '支持虚拟主机与CDN站点',
            'note' => '以上登录信息为Easypanel管理员面板的，非用户面板。',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'Easypanel面板地址',
                    'note' => '填写规则如：http://192.168.1.100:3312 ，不要带其他后缀',
                    'required' => true,
                ],
                'path' => [
                    'name' => '管理员面板路径',
                    'type' => 'input',
                    'placeholder' => '留空默认为/admin',
                ],
                'username' => [
                    'name' => '管理员用户名',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'skey' => [
                    'name' => '面板安全码',
                    'type' => 'input',
                    'placeholder' => '管理员面板->服务器设置->面板通信安全码',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'target' => [
                    'name' => '部署对象',
                    'type' => 'radio',
                    'options' => [
                        '0' => '网站',
                        '1' => 'EasyPanel面板',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'name' => [
                    'name' => '网站用户名',
                    'type' => 'tags',
                    'placeholder' => '填写要部署证书的网站用户名，支持多个',
                    'show' => 'target==0',
                    'required' => true,
                ],
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => '网站SSL证书',
                        '1' => '单域名SSL证书',
                    ],
                    'show' => 'target==0',
                    'value' => '0',
                    'required' => true,
                ],
                'domains' => [
                    'name' => '域名列表',
                    'type' => 'tags',
                    'placeholder' => '填写要部署证书的域名，支持多个',
                    'show' => 'type==1',
                    'required' => true,
                ],
            ],
        ],
        'safeline' => [
            'name' => '雷池WAF',
            'class' => 1,
            'icon' => 'safeline.png',
            'desc' => '',
            'note' => null,
            'tasknote' => '系统会根据关联SSL证书的域名，自动更新对应证书',
            'inputs' => [
                'url' => [
                    'name' => '控制台地址',
                    'type' => 'input',
                    'placeholder' => '雷池WAF控制台地址',
                    'note' => '填写规则如：https://192.168.1.100:9443 ，不要带其他后缀',
                    'required' => true,
                ],
                'token' => [
                    'name' => 'API Token',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [],
        ],
        'btwaf' => [
            'name' => '堡塔云WAF',
            'class' => 1,
            'icon' => 'bt.png',
            'desc' => '',
            'note' => null,
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '堡塔云WAF面板地址',
                    'note' => '填写规则如：http://192.168.1.100:8379 ，不要带其他后缀',
                    'required' => true,
                ],
                'key' => [
                    'name' => '接口密钥',
                    'type' => 'input',
                    'placeholder' => '面板设置->API接口',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => '网站的证书',
                        '1' => '面板本身的证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'sites' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站名称，每行一个',
                    'required' => true,
                    'show' => 'type==0',
                ],
            ],
        ],
        'cdnfly' => [
            'name' => 'Cdnfly',
            'class' => 1,
            'icon' => 'waf.png',
            'desc' => '',
            'note' => '登录Cdnfly控制台->账户中心->API密钥，点击开启后获取',
            'inputs' => [
                'url' => [
                    'name' => '控制台地址',
                    'type' => 'input',
                    'placeholder' => 'Cdnfly控制台地址',
                    'note' => '填写示例：http://demo.cdnfly.cn',
                    'required' => true,
                ],
                'auth' => [
                    'name' => '认证方式',
                    'type' => 'radio',
                    'options' => [
                        '0' => '接口密钥',
                        '1' => '模拟登录',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'api_key' => [
                    'name' => 'api_key',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                    'show' => 'auth==0',
                ],
                'api_secret' => [
                    'name' => 'api_secret',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                    'show' => 'auth==0',
                ],
                'username' => [
                    'name' => '登录账号',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                    'show' => 'auth==1',
                ],
                'password' => [
                    'name' => '登录密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                    'show' => 'auth==1',
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '留空则为添加证书',
                    'note' => '在网站管理->证书管理查看证书的ID，注意域名是否与证书匹配',
                ],
            ],
        ],
        'lecdn' => [
            'name' => 'LeCDN',
            'class' => 1,
            'icon' => 'waf.png',
            'desc' => '',
            'note' => null,
            'inputs' => [
                'url' => [
                    'name' => '控制台地址',
                    'type' => 'input',
                    'placeholder' => 'LeCDN控制台地址',
                    'note' => '填写示例：http://demo.xxxx.cn',
                    'required' => true,
                ],
                'auth' => [
                    'name' => '认证方式',
                    'type' => 'radio',
                    'options' => [
                        '0' => '账号密码(旧版)',
                        '1' => 'API访问令牌',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'api_key' => [
                    'name' => 'API访问令牌',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                    'show' => 'auth==1',
                ],
                'email' => [
                    'name' => '邮箱地址',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                    'show' => 'auth==0',
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                    'show' => 'auth==0',
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '留空则为添加证书',
                    'note' => '在站点->证书管理查看证书的ID，注意域名是否与证书匹配',
                ],
            ],
        ],
        'goedge' => [
            'name' => 'GoEdge',
            'class' => 1,
            'icon' => 'waf.png',
            'desc' => '支持GoEdge与FlexCDN',
            'note' => '需要先<a href="https://goedge.cloud/docs/API/Settings.md" target="_blank" rel="noreferrer">开启HTTP API端口</a>',
            'tasknote' => '系统会根据关联SSL证书的域名，自动更新对应证书',
            'inputs' => [
                'url' => [
                    'name' => 'HTTP API地址',
                    'type' => 'input',
                    'placeholder' => 'HTTP API地址',
                    'note' => 'http://你的IP:端口',
                    'required' => true,
                ],
                'accessKeyId' => [
                    'name' => 'AccessKey ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'accessKey' => [
                    'name' => 'AccessKey密钥',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'usertype' => [
                    'name' => '用户类型',
                    'type' => 'radio',
                    'options' => [
                        'user' => '平台用户',
                        'admin' => '系统用户',
                    ],
                    'value' => 'user',
                    'required' => true,
                ],
                'systype' => [
                    'name' => '系统类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => 'GoEdge',
                        '1' => 'FlexCDN',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [],
        ],
        'uusec' => [
            'name' => '南墙WAF',
            'class' => 1,
            'icon' => 'waf.png',
            'desc' => '',
            'note' => null,
            'inputs' => [
                'url' => [
                    'name' => '控制台地址',
                    'type' => 'input',
                    'placeholder' => '南墙WAF控制台地址',
                    'note' => '填写规则如：http://192.168.1.100:4443 ，不要带其他后缀',
                    'required' => true,
                ],
                'username' => [
                    'name' => '用户名',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '在证书管理查看证书的ID，注意域名是否与证书匹配',
                    'required' => true,
                ],
                'name' => [
                    'name' => '证书名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '在证书管理查看证书的名称',
                    'required' => true,
                ],
            ],
        ],
        'samwaf' => [
            'name' => 'SamWaf',
            'class' => 1,
            'icon' => 'waf.png',
            'desc' => '支持部署到SamWaf证书夹',
            'note' => '登录SamWaf控制台->开放平台->密钥管理，创建后获取API Key。需先在系统配置中开启开放平台。',
            'inputs' => [
                'url' => [
                    'name' => '控制台地址',
                    'type' => 'input',
                    'placeholder' => 'SamWaf控制台地址',
                    'note' => '填写示例：http://192.168.1.100:26666 ，不要带其他后缀。若启用了安全访问路径，则填写 http://IP:端口/安全码',
                    'required' => true,
                ],
                'api_key' => [
                    'name' => 'API Key',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '开放平台密钥，请求头 X-API-Key',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '留空则为添加证书',
                    'note' => '在证书夹查看证书的ID，注意域名是否与证书匹配',
                ],
            ],
        ],
        'opanel' => [
            'name' => '1Panel',
            'class' => 1,
            'icon' => 'opanel.png',
            'desc' => '更新面板证书管理内的SSL证书',
            'note' => null,
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '1Panel面板地址',
                    'note' => '填写规则如：http://192.168.1.100:8888 ，不要带其他后缀',
                    'required' => true,
                ],
                'key' => [
                    'name' => '接口密钥',
                    'type' => 'input',
                    'placeholder' => '1Panel面板设置->API接口',
                    'required' => true,
                ],
                'version' => [
                    'name' => '1Panel版本',
                    'type' => 'radio',
                    'options' => [
                        'v1' => '1.x',
                        'v2' => '2.x',
                    ],
                    'value' => 'v2',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => '更新已有证书',
                        '3' => '面板本身的证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '在证书列表查看ID',
                    'note' => '留空为根据关联SSL证书的域名，自动更新对应证书',
                    'show' => 'type==0',
                ],
                'node_name' => [
                    'name' => '节点名称',
                    'type' => 'textarea',
                    'placeholder' => '每行一个子节点名称',
                    'note' => '不填写时：只更新主节点证书；填写时：同时更新主节点和所有指定的子节点证书。每行填写一个子节点名称',
                    'show' => 'type==0',
                ],
            ],
        ],
        'mwpanel' => [
            'name' => 'MW面板',
            'class' => 1,
            'icon' => 'mwpanel.ico',
            'desc' => '',
            'note' => null,
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'MW面板地址',
                    'note' => '填写规则如：http://192.168.1.100:8888 ，不要带其他后缀',
                    'required' => true,
                ],
                'appid' => [
                    'name' => '应用ID',
                    'type' => 'input',
                    'placeholder' => 'MW面板设置->API接口',
                    'required' => true,
                ],
                'appsecret' => [
                    'name' => '应用密钥',
                    'type' => 'input',
                    'placeholder' => '面板设置->API接口',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => 'MW面板站点的证书',
                        '1' => 'MW面板本身的证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'sites' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站名称，每行一个',
                    'note' => '网站名称，即为网站创建时绑定的第一个域名',
                    'show' => 'type==0',
                    'required' => true,
                ],
            ],
        ],
        'acepanel' => [
            'name' => 'AcePanel',
            'class' => 1,
            'icon' => 'acepanel.svg',
            'desc' => '支持 AcePanel 3.0+ 版本使用',
            'note' => '支持 AcePanel 3.0+ 版本使用',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'AcePanel 地址',
                    'note' => '填写规则如：https://192.168.1.100:8888/xxxxxx ，带访问入口但不要带其他后缀',
                    'required' => true,
                ],
                'id' => [
                    'name' => '访问令牌ID',
                    'type' => 'input',
                    'placeholder' => '1',
                    'note' => 'AcePanel 设置->用户->访问令牌',
                    'required' => true,
                ],
                'token' => [
                    'name' => '访问令牌',
                    'type' => 'input',
                    'note' => 'AcePanel 设置->用户->访问令牌',
                    'placeholder' => '32位字符串',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => 'AcePanel 网站的证书',
                        '1' => 'AcePanel 本身的证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'sites' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站名称，每行一个',
                    'note' => '填写创建网站时设置的网站唯一名称',
                    'show' => 'type==0',
                    'required' => true,
                ],
            ],
        ],
        'ratpanel' => [
            'name' => '耗子面板',
            'class' => 1,
            'icon' => 'ratpanel.ico',
            'desc' => '支持耗子面板 v2.5+ 版本使用',
            'note' => '支持耗子面板 v2.5+ 版本使用',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '耗子面板地址',
                    'note' => '填写规则如：https://192.168.1.100:8888/xxxxxx ，带访问入口但不要带其他后缀',
                    'required' => true,
                ],
                'id' => [
                    'name' => '访问令牌ID',
                    'type' => 'input',
                    'placeholder' => '1',
                    'note' => '耗子面板设置->用户->访问令牌',
                    'required' => true,
                ],
                'token' => [
                    'name' => '访问令牌',
                    'type' => 'input',
                    'note' => '耗子面板设置->用户->访问令牌',
                    'placeholder' => '32位字符串',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'type' => [
                    'name' => '部署类型',
                    'type' => 'radio',
                    'options' => [
                        '0' => '耗子面板网站的证书',
                        '1' => '耗子面板本身的证书',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'sites' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站名称，每行一个',
                    'note' => '填写创建网站时设置的网站唯一名称',
                    'show' => 'type==0',
                    'required' => true,
                ],
            ],
        ],
        'xp' => [
            'name' => '小皮面板',
            'class' => 1,
            'icon' => 'xp.png',
            'desc' => '',
            'note' => null,
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '小皮面板地址',
                    'note' => '填写规则如：http://192.168.1.100:8888 ，不要带其他后缀',
                    'required' => true,
                ],
                'apikey' => [
                    'name' => '接口密钥',
                    'type' => 'input',
                    'placeholder' => '设置->OpenAPI接口',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'sites' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站名称，每行一个',
                    'note' => '网站名称，即为网站创建时绑定的第一个域名',
                    'required' => true,
                ],
            ],
        ],
        'amh' => [
            'name' => 'AMH面板',
            'class' => 1,
            'icon' => 'amh.ico',
            'desc' => '',
            'note' => null,
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'AMH面板地址',
                    'note' => '填写规则如：http://192.168.1.100:8888 ，不要带其他后缀',
                    'required' => true,
                ],
                'apikey' => [
                    'name' => 'API接口密钥',
                    'type' => 'input',
                    'placeholder' => '安装amapi软件后查看，是密钥不是私钥',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'env_name' => [
                    'name' => '环境名称',
                    'type' => 'input',
                    'placeholder' => '如：lnmp01',
                    'required' => true,
                ],
                'vhost_name' => [
                    'name' => '网站名称列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站标识域名，每行一个',
                    'note' => '网站标识域名一列的值，并非绑定域名',
                    'required' => true,
                ],
            ],
        ],
        'cloudpanel' => [
            'name' => 'CloudPanel',
            'class' => 1,
            'icon' => 'cloudpanel.svg',
            'desc' => '',
            'note' => '使用管理员账号密码登录面板。暂不支持已开启双因素认证的账户。',
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'CloudPanel 面板地址',
                    'note' => '填写规则如：https://192.168.1.100:8443 ，不要带其他后缀',
                    'required' => true,
                ],
                'username' => [
                    'name' => '登录用户名',
                    'type' => 'input',
                    'placeholder' => '管理员用户名',
                    'required' => true,
                ],
                'password' => [
                    'name' => '登录密码',
                    'type' => 'input',
                    'placeholder' => '管理员密码',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'sites' => [
                    'name' => '网站域名列表',
                    'type' => 'textarea',
                    'placeholder' => '填写要部署证书的网站主域名，每行一个',
                    'note' => '必须与 CloudPanel 站点列表中的主域名一致',
                    'required' => true,
                ],
            ],
        ],
        'directadmin' => [
            'name' => 'DirectAdmin',
            'class' => 1,
            'icon' => 'directadmin.png',
            'desc' => '通过 DirectAdmin 官方 API 自动部署域名 SSL 证书',
            'note' => '使用 HTTPS 和 HTTP Basic Authentication。认证密码可填写 DirectAdmin 账户密码；如服务商开放 Login Key，也可填写 Login Key。',
            'tasknote' => '填写 DirectAdmin 中已存在的目标域名。多个域名可用换行或逗号分隔；系统会分别调用 CMD_API_SSL 更新证书。',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'https://server.example.com:2222',
                    'note' => '必须使用 HTTPS，不要带 CMD_API_SSL 等路径',
                    'required' => true,
                ],
                'username' => [
                    'name' => '用户名',
                    'type' => 'input',
                    'placeholder' => 'DirectAdmin 登录用户名',
                    'required' => true,
                ],
                'password' => [
                    'name' => '认证密码',
                    'type' => 'input',
                    'placeholder' => 'DirectAdmin 账户密码或 Login Key',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0',
                ],
            ],
            'taskinputs' => [
                'domain' => [
                    'name' => 'DirectAdmin 域名',
                    'type' => 'textarea',
                    'placeholder' => "example.com\nsecond.example",
                    'note' => '必须是该 DirectAdmin 账户中已存在的域名；多个域名可换行或用逗号分隔。',
                    'required' => true,
                ],
            ],
        ],
        'synology' => [
            'name' => '群晖面板',
            'class' => 1,
            'icon' => 'synology.png',
            'desc' => '支持群晖DSM 6.x/7.x版本',
            'note' => null,
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '群晖面板地址',
                    'note' => '填写规则如：http://192.168.1.100:5000 ，不要带其他后缀',
                    'required' => true,
                ],
                'username' => [
                    'name' => '登录账号',
                    'type' => 'input',
                    'placeholder' => '必须是处于管理员用户组，不能开启双重认证',
                    'required' => true,
                ],
                'password' => [
                    'name' => '登录密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'version' => [
                    'name' => '群晖版本',
                    'type' => 'radio',
                    'options' => [
                        '0' => '7.x',
                        '1' => '6.x',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'desc' => [
                    'name' => '群晖证书描述',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '根据证书描述匹配替换对应证书，留空则根据证书通用名匹配',
                ],
            ],
        ],
        'ugreen' => [
            'name' => '绿联NAS',
            'class' => 1,
            'icon' => 'ugospro.png',
            'desc' => '更新绿联NAS（UGOS Pro）的SSL证书',
            'note' => '使用管理员账号登录。账号开启二次验证时，需要填写身份验证器（TOTP）密钥。绿联的访问令牌（ugpoa_v1）只用于 OpenCLI，不能用于控制面板证书部署。',
            'tasknote' => '系统会登录绿联NAS并导入证书。绿联UGOS不允许直接导入同名证书，续期时会先删除旧证书；证书已分配给服务时，会先临时切换到备用证书，导入完成后再切回。',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'https://192.168.1.100:9443',
                    'note' => '填写绿联NAS访问地址，不要带 /ugreen 等后缀。HTTPS默认端口9443，HTTP默认端口9999',
                    'required' => true,
                ],
                'username' => [
                    'name' => '登录账号',
                    'type' => 'input',
                    'placeholder' => '管理员账号',
                    'required' => true,
                ],
                'password' => [
                    'name' => '登录密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'otp_secret' => [
                    'name' => '二次验证密钥',
                    'type' => 'input',
                    'placeholder' => '可留空',
                    'note' => '账号开启身份验证器二次验证时填写，Base32 密钥',
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'replace' => [
                    'name' => '同名证书处理',
                    'type' => 'radio',
                    'options' => [
                        '1' => '自动替换（推荐）',
                        '0' => '不替换，直接报错',
                    ],
                    'value' => '1',
                    'required' => true,
                ],
                'standby' => [
                    'name' => '备用证书CN',
                    'type' => 'input',
                    'placeholder' => '留空自动选择',
                    'note' => '替换已分配给服务的证书时，先把服务临时切换到该证书。留空时优先使用绿联系统默认证书；必须与当前证书CN不同且未过期',
                ],
            ],
        ],
        'lucky' => [
            'name' => 'Lucky',
            'class' => 1,
            'icon' => 'lucky.png',
            'desc' => '更新Lucky证书',
            'note' => '在“设置->开发者设置”打开OpenToken开关',
            'tasknote' => '系统会根据关联SSL证书的域名，自动更新对应证书',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'Lucky 面板地址',
                    'note' => '填写规则如：https://192.168.1.100:16601 ，不要带其他后缀',
                    'required' => true,
                ],
                'path' => [
                    'name' => '安全入口',
                    'type' => 'input',
                    'note' => '未设置请留空，参考Lucky设置中的安全入口设置'
                ],
                'opentoken' => [
                    'name' => 'OpenToken',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [],
        ],
        'fnos' => [
            'name' => '飞牛OS',
            'class' => 1,
            'icon' => 'fnos.png',
            'desc' => '更新飞牛OS的证书',
            'note' => '请先配置sudo免密：<br/>
sudo visudo<br/>
#在文件最后一行增加以下内容，需要将username替换成自己的用户名<br/>
username ALL=(ALL) NOPASSWD: NOPASSWD: ALL<br/>
ctrl+x 保存退出<br/>',
            'tasknote' => '系统会根据关联SSL证书的域名，自动更新对应证书',
            'inputs' => [
                'host' => [
                    'name' => '主机地址',
                    'type' => 'input',
                    'placeholder' => '填写IP地址或域名，需开启SSH功能',
                    'required' => true,
                ],
                'port' => [
                    'name' => 'SSH端口',
                    'type' => 'input',
                    'placeholder' => '',
                    'value' => '22',
                    'required' => true,
                ],
                'username' => [
                    'name' => '用户名',
                    'type' => 'input',
                    'placeholder' => '登录用户名',
                    'value' => '',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '登录密码',
                    'required' => true,
                ],
            ],
            'taskinputs' => [],
        ],
        'nginxproxymanager' => [
            'name' => 'Nginx Proxy Manager',
            'class' => 1,
            'icon' => 'npm.svg',
            'desc' => '更新 Nginx Proxy Manager 的自定义证书并自动绑定 Proxy Host',
            'note' => '填写 Nginx Proxy Manager 面板地址与登录账号密码，系统将通过官方 API 登录并执行证书更新。',
            'tasknote' => '如填写证书ID则优先更新该自定义证书；留空时系统会根据当前证书订单的域名在 NPM 中匹配 Proxy Host，并在首次成功后自动保存证书ID，后续续期优先走该ID，不再依赖域名匹配。',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'Nginx Proxy Manager 面板地址',
                    'note' => '填写规则如：http://192.168.1.100:81 ，不要带 /api 等后缀',
                    'required' => true,
                ],
                'email' => [
                    'name' => '登录邮箱',
                    'type' => 'input',
                    'placeholder' => 'NPM 登录邮箱',
                    'validator' => 'email',
                    'required' => true,
                ],
                'password' => [
                    'name' => '登录密码',
                    'type' => 'input',
                    'placeholder' => 'NPM 登录密码',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '留空则按域名匹配 Proxy Host 并自动回填',
                    'note' => '优先级最高。填写后将直接更新该自定义证书ID；仅支持 NPM 中 provider 为 other 的自定义证书。',
                ],
                'host_id' => [
                    'name' => 'Proxy Host ID',
                    'type' => 'input',
                    'placeholder' => '可留空，留空则按域名自动匹配',
                    'note' => '可选。未填写证书ID时，若填写此项则仅处理指定 Proxy Host；若留空则按当前证书订单域名自动查找匹配的 Proxy Host。',
                ],
            ],
        ],
        'proxmox' => [
            'name' => 'Proxmox VE',
            'class' => 1,
            'icon' => 'proxmox.ico',
            'desc' => '部署到PVE节点',
            'note' => '在“权限->API令牌”添加令牌，不要选特权分离',
            'tasknote' => '',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => 'Proxmox VE 面板地址',
                    'note' => '填写规则如：https://192.168.1.100:8006 ，不要带其他后缀',
                    'required' => true,
                ],
                'api_user' => [
                    'name' => 'API令牌ID',
                    'type' => 'input',
                    'placeholder' => '用户!令牌名称',
                    'required' => true,
                ],
                'api_key' => [
                    'name' => 'API令牌密钥',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'node' => [
                    'name' => '节点名称',
                    'type' => 'input',
                    'placeholder' => '要部署证书的节点',
                    'required' => true,
                ],
            ],
        ],
        'ikuai' => [
            'name' => '爱快路由',
            'class' => 1,
            'icon' => 'server.png',
            'desc' => '更新爱快4.0管理页面的SSL证书',
            'note' => '仅支持爱快4.0及以上版本，需要在爱快后台创建API令牌，且令牌拥有系统证书的读写权限',
            'tasknote' => '系统会自动更新爱快管理页面使用的自定义SSL证书，并启用该证书',
            'inputs' => [
                'url' => [
                    'name' => '面板地址',
                    'type' => 'input',
                    'placeholder' => '爱快管理页面地址',
                    'note' => '填写规则如：https://192.168.1.1 ，非默认端口需加上端口号，不要带其他后缀',
                    'required' => true,
                ],
                'token' => [
                    'name' => 'API令牌',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [],
        ],
        'k8s' => [
            'name' => 'K8S',
            'class' => 1,
            'icon' => 'server.png',
            'desc' => '部署到K8S集群的Secret和Ingress',
            'note' => '支持部署到K8S集群的Secret和Ingress',
            'tasknote' => '',
            'inputs' => [
                'name' => [
                    'name' => '名称',
                    'type' => 'input',
                    'placeholder' => '仅用于区分',
                    'required' => true,
                ],
                'kubeconfig' => [
                    'name' => 'kubeconfig',
                    'type' => 'textarea',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'namespace' => [
                    'name' => '命名空间',
                    'type' => 'input',
                    'value' => 'default',
                    'required' => true,
                ],
                'secret_name' => [
                    'name' => 'Secret名称',
                    'type' => 'input',
                    'placeholder' => '如果Secret不存在，则自动创建',
                    'required' => true,
                ],
                'ingresses' => [
                    'name' => 'Ingress名称',
                    'type' => 'input',
                    'placeholder' => '多个用英文逗号分隔，可留空，留空则只更新Secret',
                ],
            ],
        ],
        'aliyun' => [
            'name' => '阿里云',
            'class' => 2,
            'icon' => 'aliyun.png',
            'desc' => '支持部署到阿里云CDN、ESA、SLB、OSS、WAF、FC等服务',
            'note' => '支持部署到阿里云CDN、ESA、SLB、OSS、WAF、FC等服务',
            'tasknote' => '',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'AccessKeySecret' => [
                    'name' => 'AccessKeySecret',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'内容分发CDN'],
                        ['value'=>'dcdn', 'label'=>'全站加速DCDN'],
                        ['value'=>'esa', 'label'=>'边缘安全加速ESA'],
                        ['value'=>'esa_saas', 'label'=>'边缘安全加速ESA SaaS'],
                        ['value'=>'oss', 'label'=>'对象存储OSS'],
                        ['value'=>'waf', 'label'=>'Web应用防火墙3.0'],
                        ['value'=>'wafres', 'label'=>'Web应用防火墙3.0(云产品接入)'],
                        ['value'=>'waf2', 'label'=>'Web应用防火墙2.0'],
                        ['value'=>'clb', 'label'=>'传统型负载均衡CLB'],
                        ['value'=>'alb', 'label'=>'应用型负载均衡ALB'],
                        ['value'=>'nlb', 'label'=>'网络型负载均衡NLB'],
                        ['value'=>'api', 'label'=>'API网关'],
                        ['value'=>'ddoscoo', 'label'=>'DDoS高防'],
                        ['value'=>'live', 'label'=>'视频直播'],
                        ['value'=>'vod', 'label'=>'视频点播'],
                        ['value'=>'fc', 'label'=>'函数计算3.0'],
                        ['value'=>'fc2', 'label'=>'函数计算2.0'],
                        ['value'=>'ga', 'label'=>'全球加速'],
                        ['value'=>'upload', 'label'=>'上传到证书管理'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'esa_sitename' => [
                    'name' => 'ESA站点域名',
                    'type' => 'input',
                    'placeholder' => 'ESA添加的站点主域名',
                    'show' => 'product==\'esa\' || product == \'esa_saas\'',
                    'required' => true,
                ],
                'esa_saas_sitename' => [
                    'name' => 'ESA SAAS站点域名',
                    'type' => 'textarea',
                    'placeholder' => '每行一个域名',
                    'show' => 'product == \'esa_saas\'',
                    'required' => true,
                ],
                'oss_endpoint' => [
                    'name' => 'Endpoint地址',
                    'type' => 'input',
                    'placeholder' => '填写示例：oss-cn-hangzhou.aliyuncs.com',
                    'show' => 'product==\'oss\'',
                    'required' => true,
                ],
                'oss_bucket' => [
                    'name' => 'Bucket名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'oss\'',
                    'required' => true,
                ],
                'region' => [
                    'name' => '所属地域',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cn-hangzhou', 'label'=>'中国内地'],
                        ['value'=>'ap-southeast-1', 'label'=>'非中国内地'],
                    ],
                    'value' => 'cn-hangzhou',
                    'show' => 'product==\'waf\'||product==\'waf2\'||product==\'wafres\'||product==\'ddoscoo\'||product==\'esa\'||product==\'esa_saas\'',
                    'required' => true,
                ],
                'regionid' => [
                    'name' => '所属地域ID',
                    'type' => 'input',
                    'placeholder' => '填写示例：cn-hangzhou',
                    'show' => 'product==\'api\'||product==\'clb\'||product==\'alb\'||product==\'nlb\'',
                    'value' => 'cn-hangzhou',
                    'required' => true,
                ],
                'api_groupid' => [
                    'name' => 'API分组ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'api\'',
                    'required' => true,
                ],
                'fc_cname' => [
                    'name' => '域名CNAME地址',
                    'type' => 'input',
                    'placeholder' => '填写示例：<账号ID>.cn-shanghai.fc.aliyuncs.com',
                    'show' => 'product==\'fc\'||product==\'fc2\'',
                    'required' => true,
                ],
                'clb_id' => [
                    'name' => '负载均衡实例ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'clb\'',
                    'required' => true,
                ],
                'clb_port' => [
                    'name' => 'HTTPS监听端口',
                    'type' => 'input',
                    'placeholder' => '',
                    'value' => '443',
                    'show' => 'product==\'clb\'',
                    'required' => true,
                ],
                'alb_listener_id' => [
                    'name' => '监听ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'alb\'',
                    'note' => '进入ALB实例详情->监听列表，复制监听ID（只支持HTTPS或QUIC监听协议）',
                    'required' => true,
                ],
                'nlb_listener_id' => [
                    'name' => '监听ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'nlb\'',
                    'note' => '进入NLB实例详情->监听列表，复制监听ID（只支持TCPSSL监听协议）',
                    'required' => true,
                ],
                'ga_id' => [
                    'name' => '全球加速实例ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'ga\'',
                    'required' => true,
                ],
                'ga_listener_id' => [
                    'name' => '监听ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'ga\'',
                    'note' => '进入实例详情->监听列表，复制监听ID（只支持HTTPS监听协议）',
                    'required' => true,
                ],
                'waf_resource_id' => [
                    'name' => '云产品防护对象ID',
                    'type' => 'input',
                    'placeholder' => '多个ID可用,隔开',
                    'show' => 'product==\'wafres\'',
                    'note' => '进入查看防护对象，对象名称一列即为云产品防护对象ID',
                    'required' => true,
                ],
                'deploy_type' => [
                    'name' => '部署证书类型',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'0', 'label'=>'默认证书'],
                        ['value'=>'1', 'label'=>'扩展证书'],
                    ],
                    'value' => '0',
                    'show' => 'product==\'clb\'||product==\'alb\'||product==\'nlb\'||product==\'ga\'||product==\'wafres\'',
                    'required' => true,
                ],
                'clb_domain' => [
                    'name' => '扩展域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product==\'clb\'&&deploy_type==1||product==\'ga\'&&deploy_type==1',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product!=\'esa\'&&product!=\'esa_saas\'&&product!=\'clb\'&&product!=\'alb\'&&product!=\'nlb\'&&product!=\'ga\'&&product!=\'upload\'&&product!=\'wafres\'',
                    'required' => true,
                ],
            ],
        ],
        'tencent' => [
            'name' => '腾讯云',
            'class' => 2,
            'icon' => 'tencent.png',
            'desc' => '支持部署到腾讯云CDN、EO、CLB、COS、TKE、SCF等服务',
            'note' => '支持部署到腾讯云CDN、EO、CLB、COS、TKE、SCF等服务',
            'tasknote' => '',
            'inputs' => [
                'SecretId' => [
                    'name' => 'SecretId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretKey' => [
                    'name' => 'SecretKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'内容分发网络CDN'],
                        ['value'=>'teo', 'label'=>'边缘安全加速EO'],
                        ['value'=>'waf', 'label'=>'Web应用防火墙WAF'],
                        ['value'=>'cos', 'label'=>'对象存储COS'],
                        ['value'=>'clb', 'label'=>'负载均衡CLB'],
                        ['value'=>'tke', 'label'=>'容器服务TKE'],
                        ['value'=>'scf', 'label'=>'云函数SCF'],
                        ['value'=>'ddos', 'label'=>'DDoS防护'],
                        ['value'=>'live', 'label'=>'云直播LIVE'],
                        ['value'=>'vod', 'label'=>'云点播VOD'],
                        ['value'=>'tse', 'label'=>'云原生API网关TSE'],
                        ['value'=>'tcb', 'label'=>'云开发TCB'],
                        ['value'=>'lighthouse', 'label'=>'轻量应用服务器'],
                        ['value'=>'upload', 'label'=>'上传到证书管理'],
                        ['value'=>'update', 'label'=>'更新证书内容（证书ID不变）'],
                        ['value'=>'update_new', 'label'=>'更新证书内容（生成新的ID）'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'regionid' => [
                    'name' => '所属地域ID',
                    'type' => 'input',
                    'placeholder' => '填写示例：ap-guangzhou',
                    'show' => 'product==\'clb\'||product==\'cos\'||product==\'tse\'||product==\'tke\'||product==\'lighthouse\'||product==\'scf\'',
                    'value' => '',
                    'required' => true,
                ],
                'region' => [
                    'name' => '所属地域',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'ap-guangzhou', 'label'=>'中国大陆'],
                        ['value'=>'ap-seoul', 'label'=>'非中国大陆'],
                    ],
                    'value' => 'ap-guangzhou',
                    'show' => 'product==\'waf\'',
                    'required' => true,
                ],
                'clb_id' => [
                    'name' => '负载均衡ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'clb\'',
                    'required' => true,
                ],
                'clb_listener_id' => [
                    'name' => '监听器ID',
                    'type' => 'input',
                    'placeholder' => '可留空，会自动根据域名或负载均衡ID查找',
                    'show' => 'product==\'clb\'',
                ],
                'clb_domain' => [
                    'name' => '绑定的域名',
                    'type' => 'input',
                    'placeholder' => '若监听器开启SNI，则域名必填；若关闭SNI，则域名留空',
                    'show' => 'product==\'clb\'',
                ],
                'tke_cluster_id' => [
                    'name' => '集群ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'tke\'',
                    'required' => true,
                ],
                'tke_namespace' => [
                    'name' => '命名空间',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'tke\'',
                    'required' => true,
                ],
                'tke_secret' => [
                    'name' => '证书的secret名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'tke\'',
                    'required' => true,
                ],
                'cos_bucket' => [
                    'name' => '存储桶名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'cos\'',
                    'required' => true,
                ],
                'lighthouse_id' => [
                    'name' => '实例ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'lighthouse\'||product==\'ddos\'',
                    'required' => true,
                ],
                'site_type' => [
                    'name' => '站点类型',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cn', 'label'=>'国内站'],
                        ['value'=>'intl', 'label'=>'国际站'],
                    ],
                    'value' => 'cn',
                    'show' => 'product==\'teo\'',
                    'required' => true,
                ],
                'site_id' => [
                    'name' => '站点ID',
                    'type' => 'input',
                    'placeholder' => '类似于zone-xxxx，在站点列表或概览页面查看',
                    'show' => 'product==\'teo\'',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product!=\'clb\'&&product!=\'tke\'&&product!=\'upload\'&&product!=\'update\'&&product!=\'update_new\'',
                    'note' => 'CDN、EO、WAF支持多个域名，其他产品只能填写1个域名',
                    'required' => true,
                ],
                'cert_id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '要更新的证书ID，在我的证书列表查看',
                    'show' => 'product==\'update\'||product==\'update_new\'',
                    'required' => true,
                    'note' => '如果使用证书ID不变接口更新，则需联系加白使用',
                ],
                'delete_old_cert' => [
                    'name' => '更新成功后删除旧证书',
                    'type' => 'checkbox',
                    'value' => false,
                    'show' => 'product==\'update_new\'',
                ],
            ],
        ],
        'huawei' => [
            'name' => '华为云',
            'class' => 2,
            'icon' => 'huawei.ico',
            'desc' => '支持部署到华为云CDN、ELB、WAF等服务',
            'note' => '支持部署到华为云CDN、ELB、WAF等服务',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretAccessKey' => [
                    'name' => 'SecretAccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'内容分发网络CDN'],
                        ['value'=>'elb', 'label'=>'弹性负载均衡ELB'],
                        ['value'=>'waf', 'label'=>'Web应用防火墙WAF'],
                        ['value'=>'obs', 'label'=>'对象存储服务OBS'],
                        ['value'=>'upload', 'label'=>'上传到证书管理'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'obs_endpoint' => [
                    'name' => 'Endpoint地址',
                    'type' => 'input',
                    'placeholder' => '填写示例：obs.cn-north-4.myhuaweicloud.com',
                    'show' => 'product==\'obs\'',
                    'required' => true,
                ],
                'obs_bucket' => [
                    'name' => '桶名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'obs\'',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product==\'cdn\'||product==\'obs\'',
                    'required' => true,
                ],
                'project_id' => [
                    'name' => '项目ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'elb\'||product==\'waf\'',
                    'note' => '项目ID可在我的凭证->项目列表页面查看',
                    'required' => true,
                ],
                'region_id' => [
                    'name' => '区域ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'elb\'||product==\'waf\'',
                    'note' => '区域ID可在<a href="https://console.huaweicloud.com/apiexplorer/#/endpoint" target="_blank" rel="noreferrer">此页面查找</a>',
                    'required' => true,
                ],
                'cert_id' => [
                    'name' => '要更新的证书ID',
                    'type' => 'input',
                    'placeholder' => '在ELB控制台->证书管理->查看已上传的证书ID',
                    'show' => 'product==\'elb\'||product==\'waf\'',
                    'required' => true,
                ],
            ],
        ],
        'ucloud' => [
            'name' => 'UCloud',
            'class' => 2,
            'icon' => 'ucloud.ico',
            'desc' => '支持部署到UCDN',
            'note' => '支持部署到UCDN',
            'inputs' => [
                'PublicKey' => [
                    'name' => '公钥',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'PrivateKey' => [
                    'name' => '私钥',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
            ],
            'taskinputs' => [
                'domain_id' => [
                    'name' => '云分发资源ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '在云分发-域名管理-域名基本信息页面查看',
                    'required' => true,
                ],
            ],
        ],
        'qiniu' => [
            'name' => '七牛云',
            'class' => 2,
            'icon' => 'qiniu.ico',
            'desc' => '支持部署到七牛云CDN、OSS',
            'note' => '支持部署到七牛云CDN、OSS',
            'inputs' => [
                'AccessKey' => [
                    'name' => 'AccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretKey' => [
                    'name' => 'SecretKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'CDN'],
                        ['value'=>'oss', 'label'=>'OSS'],
                        ['value'=>'pili', 'label'=>'视频直播'],
                        ['value'=>'upload', 'label'=>'上传到证书管理'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'pili_hub' => [
                    'name' => '直播空间名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'pili\'',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product!=\'upload\'',
                    'required' => true,
                ],
            ],
        ],
        'doge' => [
            'name' => '多吉云',
            'class' => 2,
            'icon' => 'doge.png',
            'desc' => '支持部署到多吉云融合CDN',
            'note' => '支持部署到多吉云融合CDN',
            'inputs' => [
                'AccessKey' => [
                    'name' => 'AccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretKey' => [
                    'name' => 'SecretKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'domain' => [
                    'name' => 'CDN域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'required' => true,
                ],
            ],
        ],
        'axisnow' => [
            'name' => 'AxisNow',
            'class' => 2,
            'icon' => 'axisnow.png',
            'desc' => '支持上传证书到AxisNow平台',
            'note' => '支持上传证书到AxisNow平台',
            'inputs' => [
                'name' => [
                    'name' => '租户名',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'token' => [
                    'name' => 'API 令牌',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [],
        ],
        'upyun' => [
            'name' => '又拍云',
            'class' => 2,
            'icon' => 'upyun.ico',
            'desc' => '支持部署到又拍云CDN',
            'note' => '支持部署到又拍云CDN',
            'tasknote' => '系统会根据关联SSL证书的域名，进行证书的迁移操作',
            'inputs' => [
                'username' => [
                    'name' => '用户名',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
        ],
        'baidu' => [
            'name' => '百度云',
            'class' => 2,
            'icon' => 'baidu.ico',
            'desc' => '支持部署到百度云CDN、BLB',
            'note' => '支持部署到百度云CDN、BLB',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretAccessKey' => [
                    'name' => 'SecretAccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'CDN'],
                        ['value'=>'blb', 'label'=>'普通型BLB'],
                        ['value'=>'appblb', 'label'=>'应用型BLB'],
                        ['value'=>'upload', 'label'=>'上传到证书管理'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product==\'cdn\'',
                    'required' => true,
                ],
                'region' => [
                    'name' => '所属地域',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'bj', 'label'=>'北京'],
                        ['value'=>'gz', 'label'=>'广州'],
                        ['value'=>'su', 'label'=>'苏州'],
                        ['value'=>'hkg', 'label'=>'香港'],
                        ['value'=>'fwh', 'label'=>'武汉'],
                        ['value'=>'bd', 'label'=>'保定'],
                        ['value'=>'fsh', 'label'=>'上海'],
                        ['value'=>'sin', 'label'=>'新加坡'],
                    ],
                    'value' => 'bj',
                    'show' => 'product==\'blb\'||product==\'appblb\'',
                    'required' => true,
                ],
                'blb_id' => [
                    'name' => '负载均衡实例ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'blb\'||product==\'appblb\'',
                    'required' => true,
                ],
                'blb_port' => [
                    'name' => 'HTTPS监听端口',
                    'type' => 'input',
                    'placeholder' => '',
                    'value' => '443',
                    'show' => 'product==\'blb\'||product==\'appblb\'',
                    'required' => true,
                ],
            ],
        ],
        'ksyun' => [
            'name' => '金山云',
            'class' => 2,
            'icon' => 'ksyun.ico',
            'desc' => '支持部署到金山云CDN',
            'note' => '支持部署到金山云CDN',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretAccessKey' => [
                    'name' => 'SecretAccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'CDN'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product==\'cdn\'',
                    'required' => true,
                ],
            ],
        ],
        'huoshan' => [
            'name' => '火山引擎',
            'class' => 2,
            'icon' => 'huoshan.ico',
            'desc' => '支持部署到火山引擎CDN、CLB、TOS、直播、veImageX',
            'note' => '支持部署到火山引擎CDN、CLB、TOS、直播、veImageX',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretAccessKey' => [
                    'name' => 'SecretAccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'内容分发网络CDN'],
                        ['value'=>'dcdn', 'label'=>'全站加速DCDN'],
                        ['value'=>'clb', 'label'=>'负载均衡CLB'],
                        ['value'=>'alb', 'label'=>'应用型负载均衡ALB'],
                        ['value'=>'tos', 'label'=>'对象存储TOS'],
                        ['value'=>'live', 'label'=>'视频直播'],
                        ['value'=>'vod', 'label'=>'视频点播'],
                        ['value'=>'imagex', 'label'=>'veImageX'],
                        ['value'=>'upload', 'label'=>'上传到证书管理'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'bucket_domain' => [
                    'name' => 'Bucket域名',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'tos\'',
                    'required' => true,
                ],
                'vod_space_name' => [
                    'name' => '点播空间名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'vod\'',
                    'required' => true,
                ],
                'vod_domain_type' => [
                    'name' => '点播域名类型',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'play', 'label'=>'点播加速域名和自定义源站加速域名'],
                        ['value'=>'image', 'label'=>'封面加速域名'],
                    ],
                    'show' => 'product==\'vod\'',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'show' => 'product!=\'clb\'&&product!=\'alb\'&&product!=\'upload\'',
                    'required' => true,
                ],
                'listener_id' => [
                    'name' => '监听器ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'clb\'||product==\'alb\'',
                    'required' => true,
                ],
                'project_name' => [
                    'name' => '证书上传项目名称',
                    'type' => 'input',
                    'placeholder' => '证书实例所属的火山引擎项目名称。如果不设置该参数，证书实例会属于default项目。',
                    'required' => false,
                ],
            ],
        ],
        'west' => [
            'name' => '西部数码',
            'class' => 2,
            'icon' => 'west.ico',
            'desc' => '支持部署到西部数码虚拟主机',
            'note' => '支持部署到西部数码虚拟主机',
            'inputs' => [
                'username' => [
                    'name' => '用户名',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'api_password' => [
                    'name' => 'API密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'sitename' => [
                    'name' => 'FTP账号',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
            ],
        ],
        'wangsu' => [
            'name' => '网宿科技',
            'class' => 2,
            'icon' => 'wangsu.ico',
            'desc' => '支持部署到网宿CDN',
            'note' => '适用产品：网页加速、下载分发、全站加速、点播分发、直播分发、上传加速、移动加速、上网加速、S-P2P、PCDN、应用性能管理、WEB应用防火墙、BotGuard爬虫管理、WSS、DMS、DDoS云清洗、应用加速、应用安全加速解决方案、IPv6一体化解决方案、电商安全加速解决方案、金融安全加速解决方案、政企安全加速解决方案、DDoS云清洗(非网站业务)、区块链安全加速解决方案、IPv6安全加速解决方案、CDN Pro。暂不支持AKSK鉴权。',
            'inputs' => [
                'username' => [
                    'name' => '账号',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'apiKey' => [
                    'name' => 'APIKEY',
                    'type' => 'input',
                    'placeholder' => '自行联系提供商申请',
                    'required' => true,
                ],
                'spKey' => [
                    'name' => '特殊KEY',
                    'type' => 'input',
                    'placeholder' => '特殊场景下才需要使用的APIKEY，留空默认同APIKEY',
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'CDN'],
                        ['value'=>'cdnpro', 'label'=>'CDN Pro'],
                        ['value'=>'cdnpro_certificate', 'label'=>'CDN Pro证书管理'],
                        ['value'=>'certificate', 'label'=>'证书管理']
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'domains' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'show' => 'product==\'cdn\'',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'input',
                    'show' => 'product==\'cdnpro\'',
                    'placeholder' => '不支持输入多个域名',
                    'required' => true,
                ],
                'cert_id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'show' => 'product==\'certificate\'||product==\'cdnpro_certificate\'',
                    'placeholder' => '',
                    'required' => true,
                ],
            ],
        ],
        'baishan' => [
            'name' => '白山云',
            'class' => 2,
            'icon' => 'waf.png',
            'desc' => '替换白山云证书管理内的证书',
            'note' => null,
            'inputs' => [
                'account' => [
                    'name' => '账户名',
                    'type' => 'input',
                    'placeholder' => '仅用作标记',
                    'required' => true,
                ],
                'token' => [
                    'name' => 'token',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '自行联系提供商申请',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '在证书管理页面查看，注意域名是否与证书匹配',
                    'required' => true,
                ],
            ],
        ],
        'ctyun' => [
            'name' => '天翼云',
            'class' => 2,
            'icon' => 'ctyun.ico',
            'desc' => '支持部署到天翼云CDN、边缘加速',
            'note' => '支持部署到天翼云CDN、边缘加速',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretAccessKey' => [
                    'name' => 'SecretAccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cdn', 'label'=>'CDN加速'],
                        ['value'=>'icdn', 'label'=>'全站加速'],
                        ['value'=>'accessone', 'label'=>'边缘安全加速平台'],
                        ['value'=>'cf', 'label'=>'函数计算'],
                    ],
                    'value' => 'cdn',
                    'required' => true,
                ],
                'region_id' => [
                    'name' => '所属地域',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'bb9fdb42056f11eda1610242ac110002', 'label'=>'华东1'],
                        ['value'=>'200000002368', 'label'=>'西南1'],
                    ],
                    'value' => 'bb9fdb42056f11eda1610242ac110002',
                    'show' => 'product==\'cf\'',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定的域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'required' => true,
                ],
            ],
        ],
        'kuocai' => [
            'name' => '括彩云',
            'class' => 2,
            'icon' => 'kuocai.jpg',
            'desc' => '替换括彩云证书管理内的证书',
            'note' => '支持括彩云及其代理商，填写控制台登录账号及密码',
            'inputs' => [
                'username' => [
                    'name' => '账号',
                    'type' => 'input',
                    'placeholder' => '控制台账号',
                    'note' => '填写手机号或邮箱',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '控制台密码',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '域名ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '在控制台->我的域名->配置复制浏览器地址栏显示的域名ID（19位数字），注意域名是否与证书匹配',
                    'required' => true,
                ],
            ],
        ],
        'qzyun' => [
            'name' => '全栈云',
            'class' => 2,
            'icon' => 'qzyun.svg',
            'desc' => '更新全栈云证书管理中的证书',
            'note' => '填写 panel.qzyun.cn 的登录邮箱和密码',
            'inputs' => [
                'email' => [
                    'name' => '登录邮箱',
                    'type' => 'input',
                    'placeholder' => '全栈云账号邮箱',
                    'validator' => 'email',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '全栈云登录密码',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'certificate' => [
                    'name' => '证书名称或文档ID',
                    'type' => 'input',
                    'placeholder' => '例如 qzyun.cn',
                    'note' => '填写全栈云“证书管理”中显示的证书名称；首次部署后会自动保存内部文档ID',
                    'required' => true,
                ],
                'domain' => [
                    'name' => '绑定域名',
                    'type' => 'input',
                    'placeholder' => '例如 qzyun.cn，可留空',
                    'note' => '填写后会将证书自动绑定到全栈云对应域名',
                ],
            ],
        ],
        'rainyun' => [
            'name' => '雨云',
            'class' => 2,
            'icon' => 'waf.png',
            'desc' => '替换雨云证书管理内的证书',
            'note' => null,
            'inputs' => [
                'account' => [
                    'name' => '账号',
                    'type' => 'input',
                    'placeholder' => '仅用作标记',
                    'required' => true,
                ],
                'apikey' => [
                    'name' => 'ApiKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '在 账户设置->API密钥 页面查看',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '留空则为添加证书',
                    'note' => '在SSL证书->我的证书页面查看，注意域名是否与证书匹配',
                ],
            ],
        ],
        'unicloud' => [
            'name' => 'uniCloud',
            'class' => 2,
            'icon' => 'unicloud.png',
            'desc' => '部署到uniCloud服务空间',
            'note' => null,
            'inputs' => [
                'username' => [
                    'name' => '账号',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'spaceId' => [
                    'name' => '服务空间ID',
                    'type' => 'input',
                    'placeholder' => 'spaceId',
                    'required' => true,
                ],
                'provider' => [
                    'name' => '空间提供商',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'aliyun', 'label'=>'阿里云'],
                        ['value'=>'tencent', 'label'=>'腾讯云'],
                        ['value'=>'alipay', 'label'=>'支付宝云'],
                    ],
                    'value' => 'aliyun',
                    'required' => true,
                ],
                'domains' => [
                    'name' => '空间域名',
                    'type' => 'tags',
                    'placeholder' => '输入域名后回车添加，支持粘贴多个',
                    'required' => true,
                ],
            ],
        ],
        'aws' => [
            'name' => 'AWS',
            'class' => 2,
            'icon' => 'aws.png',
            'desc' => '支持部署到Amazon CloudFront、AWS Certificate Manager',
            'note' => '支持部署到Amazon CloudFront、AWS Certificate Manager',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretAccessKey' => [
                    'name' => 'SecretAccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'product' => [
                    'name' => '要部署的产品',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'cloudfront', 'label'=>'CloudFront'],
                        ['value'=>'acm', 'label'=>'AWS Certificate Manager'],
                    ],
                    'value' => 'acm',
                    'required' => true,
                ],
                'distribution_id' => [
                    'name' => '分配ID',
                    'type' => 'input',
                    'placeholder' => 'distributions id',
                    'show' => 'product==\'cloudfront\'',
                    'required' => true,
                ],
                'acm_arn' => [
                    'name' => 'ACM ARN',
                    'type' => 'input',
                    'placeholder' => '',
                    'show' => 'product==\'acm\'',
                    'note' => '在AWS Certificate Manager控制台查看证书的ARN',
                    'required' => true,
                ],
            ],
        ],
        'gcore' => [
            'name' => 'Gcore',
            'class' => 2,
            'icon' => 'gcore.ico',
            'desc' => '替换Gcore CDN证书',
            'note' => '在 个人资料->API令牌 页面创建API令牌',
            'inputs' => [
                'account' => [
                    'name' => '账户名',
                    'type' => 'input',
                    'placeholder' => '仅用作标记',
                    'required' => true,
                ],
                'apikey' => [
                    'name' => 'API令牌',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'id' => [
                    'name' => '证书ID',
                    'type' => 'input',
                    'placeholder' => '',
                    'note' => '在CDN->SSL证书页面查看证书的ID，注意域名是否与证书匹配',
                    'required' => true,
                ],
                'name' => [
                    'name' => '证书名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
            ],
        ],
        'cachefly' => [
            'name' => 'Cachefly',
            'class' => 2,
            'icon' => 'cloud.png',
            'desc' => '替换Cachefly CDN证书',
            'note' => '在 API Tokens 页面生成 API Token',
            'inputs' => [
                'account' => [
                    'name' => '账户名',
                    'type' => 'input',
                    'placeholder' => '仅用作标记',
                    'required' => true,
                ],
                'apikey' => [
                    'name' => 'API Token',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [

            ],
        ],
        'ssh' => [
            'name' => 'SSH服务器',
            'class' => 3,
            'icon' => 'server.png',
            'desc' => '可通过SSH连接到Linux/Windows服务器并部署证书',
            'note' => '可通过SSH连接到Linux/Windows服务器并部署证书，php需要安装ssh2扩展',
            'tasknote' => '请确保路径存在且有写入权限，路径一定要以/开头（Windows路径请使用/代替\，且需要在最开头加/）',
            'inputs' => [
                'host' => [
                    'name' => '主机地址',
                    'type' => 'input',
                    'placeholder' => '填写IP地址或域名',
                    'required' => true,
                ],
                'port' => [
                    'name' => '端口',
                    'type' => 'input',
                    'placeholder' => '',
                    'value' => '22',
                    'required' => true,
                ],
                'auth' => [
                    'name' => '认证方式',
                    'type' => 'radio',
                    'options' => [
                        '0' => '密码认证',
                        '1' => '密钥认证',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
                'username' => [
                    'name' => '用户名',
                    'type' => 'input',
                    'placeholder' => '登录用户名',
                    'value' => 'root',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => '登录密码',
                    'required' => true,
                    'show' => 'auth==0',
                ],
                'privatekey' => [
                    'name' => '私钥',
                    'type' => 'textarea',
                    'placeholder' => '填写PEM格式私钥内容',
                    'required' => true,
                    'show' => 'auth==1',
                ],
                'passphrase' => [
                    'name' => '私钥密码',
                    'type' => 'input',
                    'placeholder' => '若私钥有设置密码，请填写此项',
                    'show' => 'auth==1',
                ],
                'windows' => [
                    'name' => '是否Windows',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'note' => 'Windows系统需要先安装OpenSSH',
                    'value' => '0',
                    'required' => true,
                ],
            ],
            'taskinputs' => [
                'format' => [
                    'name' => '证书类型',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'pem', 'label'=>'PEM格式（Nginx/Apache等）'],
                        ['value'=>'pfx', 'label'=>'PFX格式（IIS/Tomcat）'],
                    ],
                    'value' => 'pem',
                    'required' => true,
                ],
                'pem_cert_file' => [
                    'name' => '证书保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/cert.pem',
                    'show' => 'format==\'pem\'',
                    'required' => true,
                ],
                'pem_key_file' => [
                    'name' => '私钥保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/key.pem',
                    'show' => 'format==\'pem\'',
                    'required' => true,
                ],
                'pfx_file' => [
                    'name' => 'PFX证书保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/cert.pfx',
                    'show' => 'format==\'pfx\'',
                    'required' => true,
                ],
                'pfx_pass' => [
                    'name' => 'PFX证书密码',
                    'type' => 'input',
                    'placeholder' => '留空为不设置密码',
                    'show' => 'format==\'pfx\'',
                ],
                'uptype' => [
                    'name' => '上传完操作',
                    'type' => 'radio',
                    'options' => [
                        '0' => '执行指定命令',
                        '1' => '部署到IIS',
                    ],
                    'value' => '0',
                    'show' => 'format==\'pfx\'',
                    'required' => true,
                ],
                'cmd_pre' => [
                    'name' => '上传前执行命令',
                    'type' => 'textarea',
                    'show' => 'format==\'pem\'||uptype==0',
                    'placeholder' => '可留空，上传前执行脚本命令',
                ],
                'cmd' => [
                    'name' => '上传完执行命令',
                    'type' => 'textarea',
                    'show' => 'format==\'pem\'||uptype==0',
                    'placeholder' => '可留空，每行一条命令，如：service nginx reload',
                ],
                'iis_domain' => [
                    'name' => '绑定的域名',
                    'type' => 'input',
                    'placeholder' => '在IIS站点绑定的https域名',
                    'show' => 'format==\'pfx\'&&uptype==1',
                ],
            ],
        ],
        'ftp' => [
            'name' => 'FTP服务器',
            'class' => 3,
            'icon' => 'server.png',
            'desc' => '可将证书上传到FTP服务器',
            'note' => '可将证书上传到FTP服务器，php需要安装ftp扩展',
            'tasknote' => '请确保路径存在且有写入权限',
            'inputs' => [
                'host' => [
                    'name' => 'FTP地址',
                    'type' => 'input',
                    'placeholder' => '填写IP地址或域名',
                    'required' => true,
                ],
                'port' => [
                    'name' => 'FTP端口',
                    'type' => 'input',
                    'placeholder' => '',
                    'value' => '21',
                    'required' => true,
                ],
                'username' => [
                    'name' => '用户名',
                    'type' => 'input',
                    'placeholder' => 'FTP登录用户名',
                    'required' => true,
                ],
                'password' => [
                    'name' => '密码',
                    'type' => 'input',
                    'placeholder' => 'FTP登录密码',
                    'required' => true,
                ],
                'secure' => [
                    'name' => '是否使用SSL',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0',
                    'required' => true,
                ],
            ],
            'taskinputs' => [
                'format' => [
                    'name' => '证书类型',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'pem', 'label'=>'PEM格式（Nginx/Apache等）'],
                        ['value'=>'pfx', 'label'=>'PFX格式（IIS）'],
                    ],
                    'value' => 'pem',
                    'required' => true,
                ],
                'pem_cert_file' => [
                    'name' => '证书保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/cert.pem',
                    'show' => 'format==\'pem\'',
                    'required' => true,
                ],
                'pem_key_file' => [
                    'name' => '私钥保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/key.pem',
                    'show' => 'format==\'pem\'',
                    'required' => true,
                ],
                'pfx_file' => [
                    'name' => 'PFX证书保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/cert.pfx',
                    'show' => 'format==\'pfx\'',
                    'required' => true,
                ],
                'pfx_pass' => [
                    'name' => 'PFX证书密码',
                    'type' => 'input',
                    'placeholder' => '留空为不设置密码',
                    'show' => 'format==\'pfx\'',
                ],
            ],
        ],
        's3storage' => [
            'name' => 'S3存储',
            'class' => 3,
            'icon' => 'cloud.png',
            'desc' => '支持将证书上传到S3兼容存储（AWS S3、MinIO等）',
            'note' => '支持AWS S3、MinIO、阿里云OSS（S3兼容模式）等S3协议兼容的对象存储服务',
            'tasknote' => '证书和私钥将以PEM格式上传到指定的存储桶路径',
            'inputs' => [
                'AccessKeyId' => [
                    'name' => 'AccessKeyId',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'SecretAccessKey' => [
                    'name' => 'SecretAccessKey',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'endpoint' => [
                    'name' => 'S3 Endpoint',
                    'type' => 'input',
                    'placeholder' => '如：s3.amazonaws.com 或 minio.example.com:9000',
                    'note' => 'AWS S3填写s3.区域.amazonaws.com，其他S3兼容服务填写对应地址',
                    'required' => true,
                ],
                'region' => [
                    'name' => '区域',
                    'type' => 'input',
                    'placeholder' => '如：us-east-1',
                    'value' => 'us-east-1',
                    'required' => true,
                ],
                'proxy' => [
                    'name' => '使用代理服务器',
                    'type' => 'radio',
                    'options' => [
                        '0' => '否',
                        '1' => '是',
                    ],
                    'value' => '0'
                ],
            ],
            'taskinputs' => [
                'bucket' => [
                    'name' => '存储桶名称',
                    'type' => 'input',
                    'placeholder' => '',
                    'required' => true,
                ],
                'cert_path' => [
                    'name' => '证书保存路径',
                    'type' => 'input',
                    'placeholder' => 'ssl/cert.pem',
                    'note' => '在存储桶内的文件路径，如 ssl/domain.com/cert.pem',
                    'required' => true,
                ],
                'key_path' => [
                    'name' => '私钥保存路径',
                    'type' => 'input',
                    'placeholder' => 'ssl/key.pem',
                    'note' => '在存储桶内的文件路径，如 ssl/domain.com/key.pem',
                    'required' => true,
                ],
            ],
        ],
        'local' => [
            'name' => '复制到本机',
            'class' => 3,
            'icon' => 'server2.png',
            'desc' => '将证书复制到本机指定路径',
            'note' => '将证书复制到本机指定路径',
            'tasknote' => '请确保php进程有对证书保存路径的写入权限，宝塔面板需关闭防跨站攻击，如果当前是Docker运行的，则需要做目录映射到宿主机。',
            'inputs' => [],
            'taskinputs' => [
                'format' => [
                    'name' => '证书类型',
                    'type' => 'select',
                    'options' => [
                        ['value'=>'pem', 'label'=>'PEM格式（Nginx/Apache等）'],
                        ['value'=>'pfx', 'label'=>'PFX格式（IIS）'],
                    ],
                    'value' => 'pem',
                    'required' => true,
                ],
                'pem_cert_file' => [
                    'name' => '证书保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/cert.pem',
                    'show' => 'format==\'pem\'',
                    'required' => true,
                ],
                'pem_key_file' => [
                    'name' => '私钥保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/key.pem',
                    'show' => 'format==\'pem\'',
                    'required' => true,
                ],
                'pfx_file' => [
                    'name' => 'PFX证书保存路径',
                    'type' => 'input',
                    'placeholder' => '/path/to/cert.pfx',
                    'show' => 'format==\'pfx\'',
                    'required' => true,
                ],
                'pfx_pass' => [
                    'name' => 'PFX证书密码',
                    'type' => 'input',
                    'placeholder' => '留空为不设置密码',
                    'show' => 'format==\'pfx\'',
                ],
                'cmd' => [
                    'name' => '复制完执行命令',
                    'type' => 'textarea',
                    'placeholder' => '可留空，每行一条命令，如：service nginx reload',
                    'note' => '如需执行命令，php需开放exec函数',
                ],
            ],
        ],
    ];

    public static $class_config = [
        1 => '自建系统',
        2 => '云服务商',
        3 => '服务器',
    ];

    public static function getList()
    {
        return self::$deploy_config;
    }

    private static function getConfig($aid)
    {
        $account = Db::name('cert_account')->where('id', $aid)->find();
        if (!$account) return false;
        return $account;
    }

    public static function getInputs($type, $config = null)
    {
        $config = $config ? json_decode($config, true) : [];
        $inputs = self::$deploy_config[$type]['inputs'];
        foreach ($inputs as &$input) {
            if (isset($config[$input['name']])) {
                $input['value'] = $config[$input['name']];
            }
        }
        return $inputs;
    }

    /**
     * @return DeployInterface|bool
     */
    public static function getModel($aid)
    {
        $account = self::getConfig($aid);
        if (!$account) return false;
        $type = $account['type'];
        $class = "\\app\\lib\\deploy\\{$type}";
        if (class_exists($class)) {
            $config = json_decode($account['config'], true);
            if (!is_array($config)) $config = [];
            $model = new $class($config);
            return $model;
        }
        return false;
    }

    /**
     * @return DeployInterface|bool
     */
    public static function getModel2($type, $config)
    {
        $class = "\\app\\lib\\deploy\\{$type}";
        if (class_exists($class)) {
            $model = new $class($config);
            return $model;
        }
        return false;
    }
}
