import re,glob,json
ids="4082 4083 4084 4085 4086 4087 4088 4089 4090 4091 4092 4095 4096 4097 4098 4099 4100 4101 4102 4103 4104 4105 4106 4107 4108 4109 4110 4111 4112 4113 4114 4115 4116 4117 4118 4119 4120 4121 4122 4123 4124 4125 4126 4127 4128 4129 4130 4131 4134 4135 4136 4137 4138 4139 4140 4141 4142 4143 4144 4145 4146 4147 4148 4149 4150 4151 4152 4153 4154 4155 4156 4157 4158 4159 4160 4161 4162 4163 4164 4165 4166 4167 4168 4169 4170 4171 4172 4173 4176 4178 4180 4182 4183 4184 4185 4187 4188 4189 4190 4191 4192 4193 4194 4195 4196 4197 4198 4199 4200 4201 4202 4203 4204 4205 4206 4207 4208 4209 4210 4211 4212 4213 4214 4215 4216 4217 4218 4219 4220 4221 4222 4223 4224 4225 4226 4227 4228 4231 4232 4234 4235 4236 4237 4238 4239 4829 4834 4838 4841 4845 4847 4849 4851 4853 4856 4859 4861 4864 4866 4868 4870 4872 4887 4898 4906 4914 4918 4963 4970 4977 4983 4990 4998 5005 5011 5018 5025 5032 5039 5045 5052 5059 5066 5073 5079 5086 5092 5099 5127 5131 5135 5139 5144 5148 5156 5166 5170 5186 5190 5194 5201 5208 5216 5223 5230 5237 5244 5251 5258 5265 5272 5279 5286 5293 5300 5307 5314 5321 5328 5335 5343 5400 5424 5473 5509 5556 5606 5614 5630 5640 5653 5660 5667 5674 5682 5689 5696 5703 5710 5717 5724 5734 5746 5752 5759 5765 5773 5780 5787 5799 5806 5814 5885 5893 5900 5907 5914 5923 5930 6136 6142 6149 6248 6263 6289 6363 6370 6379 6384 6413 6421 6432 6440 6451 6457 6463 6476 6482 6492 6504 6514 6521 6536 6546 6556 6567 6686 6690 6694 6698 6702 6741 6870 6967".split()
assert len(ids)==294
def load(f):
    D={};l=''
    for x in open(f,encoding='utf8').read().split('\n'):
        m=re.match(r'^\[(\w+)\]$',x)
        if m:l=m[1];D[l]=[]
        elif x:D[l].append(x)
    return D
A=load('kabp.txt');B={l:v[0].split(';') for l,v in load('kabk1.txt').items()}
lt=open('ltA.txt',encoding='utf8').read().strip().split('\n');A['lt']=lt[0].split(';');B['lt']=lt[1].split(';')
X={l:[r.split(';') for r in v] for l,v in load('eu3.txt').items()}
assert all(len(v)==79 for v in B.values())
R="""0 B0;1 B1;2 B2;3 B3;4 B4;5 B5;6 B6;7 B7;8 B8;9 B9;10 X33;11 B13;12 B14;13 B15;14 B16;15 B17;16 B18;17 B19;18 B20;19 B21;20 B22;21 B23 Panda Butt;22 B24 Lazy Panda;23 A22;24 B26;25 B27;26 B31 I Love You;27 B29 I Woof You;28 B30 Fun Size;29 B30 Life Is Short;30 B32;31 B33 Happy Cloud;32 B34;33 A0;34 A1;35 A2;36 B35;37 A3;38 A4;39 B36;40 B37;41 B38 Steve Irwin;42 A5;43 A6;44 B39;45 B40 You're My Honey Bun;46 B41;47 B42;48 A7 Storms Don't Last Forever;49 B43;50 B44;51 B45;52 A8 I Read Banned Books;53 B46 Star Catcher;54 B47;55 A9;56 A10;57 B48;58 B49;59 B50;60 A11;61 B51;62 B52;63 B53;64 B54;65 B55;66 A12;67 B56;68 A13;69 B57;70 A14;71 A15;72 B58;73 A16;74 A17;75 A18;76 A19;77 A20;78 A21;79 A22 Lazy Days;80 B59;81 A23;82 A24;83 B60;84 A25;85 B61;86 A26;87 A27;88 A30;89 A32 Merry Christmas;90 A34;91 A36;92 A37;93 A38;94 A39;95 B62;96 B63;97 B64;98 B65;99 B66;100 B67;101 B68 Need Coffee;102 B69;103 B70;104 B71;105 B72;106 B73 Nothing Is Impossible;107 B74;108 B75;109 B76 You Did It;110 B77;111 A41 Pride;112 A42;113 A43;114 A44;115 A45;116 A46;117 A47;118 A48;119 A49;120 A50;121 A51;122 A52;123 A53;124 A54;125 A55;126 X34 Not Today;127 X34 Feed Me Hooman;128 X34 Everything Is Fine;129 X34;130 A60;131 A61;132 A65;133 A63;134 A56 Kawaii;135 X34 Kawaii;136 B78;137 B11;138 B12;139 A28;140 A29;141 A31;142 A33;143 A35;144 X35;145 A66 Space Rider;146 A67 Dark Space;147 A68 Rocket Buddy;148 A69 Liftoff;149 A70 Pride;150 A71 Pride;151 A72 Pride;152 A73 Pride;153 A74 Pride;154 A75 Pride;155 A76 Pride;156 A77 Kawaii;157 A78 Kawaii;158 A79 Kawaii;159 A80 Kawaii;160 A81 Kawaii;161 A82 Kawaii;265 A83;266 A84;267 A85;268 A86;269 A87;270 A88;271 A89;272 A90;273 A91;274 A92;275 A93;276 A94;277 A95;278 A96;279 A97;280 A98;281 A99;293 X36;172 X0;194 X1;198 X2;200 X3;201 X4 I Don't Believe In Humans;208 X5;209 X6;216 X7 Not Normal;221 X8 Paranormal Investigator;222 X9 Humans Scare Me;224 X10;225 X11;226 X12;231 X13 Cool Cat;237 X14;241 X15;242 X16;244 X17 Silly Goose;247 X18 Bite Risk;248 X19;249 X20;250 X21 High Five;252 X22;253 X23 Naps Are My Cardio;254 X24;259 X25;260 X26 This Is Fine;292 X27;197 X28 Don't Mess With Me;171 X29 I Choose Violence;193 X30 Um Confusion;220 X31 Freedom;227 X32 Stay Pawsitive;234 F0;235 F1;236 F2;238 F3;286 F4;287 F5;288 F6;289 F7;282 F8;283 F9;284 F10;291 F11;240 G0;264 G12;185 H0,3;239 H3,2;285 H3,1;290 H3,10"""
metal={267,268,269,271,273,275,277,278,279,280,293}
O={}
for l in X:
    O[l]={}
    for r in R.split(';'):
        p=r.strip().split(' ',2); i=int(p[0]); k=p[1][0]; n=p[1][1:]; q=p[2] if len(p)>2 else ''
        if k in'AB': name=(A if k=='A' else B)[l][int(n)]
        elif k=='X': name=X[l][2][int(n)]
        else:
            t=X[l][0]; c=X[l][1]
            if not t[0]: continue
            if k=='F': name=t[0].replace('%s',c[int(n)])
            elif k=='G': name=t[1].replace('%s',c[int(n)])
            else:
                a,b=n.split(','); b=c[int(b)]
                if l=='hu': b=b.lower()
                name=t[2].replace('%s',c[int(a)],1).replace('%s',b,1)
        if not name: continue
        g=3 if i==292 else (2 if i in metal else (1 if i<162 or 265<=i<=281 or i==293 else 0))
        O[l][ids[i]]=[name,q,g]
json.dump(O,open('eu3.json','w',encoding='utf8'),ensure_ascii=False,separators=(',',':'))
print({l:len(v) for l,v in O.items()}); 
from collections import Counter
for l in O:
    d=[k for k,c in Counter((v[0],v[1]) for v in O[l].values()).items() if c>1]
    if d: print(l,d)
