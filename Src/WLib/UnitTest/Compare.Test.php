<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Type('/UnitTest/Compare'          );
  $this->Load_Type('/UnitTest/Compare/Root'     );
  $this->Load_Type('/UnitTest/Compare/Number'   );
  $this->Load_Type('/UnitTest/Compare/String'   );
  $this->Load_Type('/UnitTest/Compare/Array'    );
  $this->Load_Type('/UnitTest/Compare/Object'   );
  $this->Load_Type('/UnitTest/Compare/Call'     );
  $this->Load_Type('/UnitTest/Compare/Any'      );
  $this->Load_Type('/UnitTest/Compare/Cast'     );
  $this->Load_Type('/UnitTest/Compare/Identity' );
  $this->Load_Type('/UnitTest/Compare/Weak'     );
  $this->Load_Class('/UnitTest/Report/Log');

  Use WLib\UnitTest\T_Compare          ;
  Use WLib\UnitTest\Compare\T_Number   ;
  Use WLib\UnitTest\Compare\T_String   ;
  Use WLib\UnitTest\Compare\T_Array    ;
  Use WLib\UnitTest\Compare\T_Diff     ;
  Use WLib\UnitTest\Compare\T_Root     ;
  Use WLib\UnitTest\Compare\T_Identity ;

  Use \WLib\UnitTest\Assert;

  Class Test_UnitTest_Compare Extends C_UnitTest_Case
  {
    Function Check($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Res   =Assert::True($Cond, $Name);
      $Assert->SetContext($Old);
      Return $Res;
    }

    Function TestDefaults()
    {
      $C=T_Compare::Root();
      $this->Check('int equal'                    ,  $C->IsEqual(1, 1));
      $this->Check('int differ'                   , !$C->IsEqual(1, 2));
      $this->Check('1 vs "1" differs (strict)'    , !$C->IsEqual(1, '1'));
      $this->Check('1 vs "1" loose'               , (T_Compare::Root(['Strict'=>False]))->IsEqual(1, '1'));

      $this->Check('floats differ without delta'  , !$C->IsEqual(0.1+0.2, 0.3));
      $this->Check('floats equal with delta'      ,  (T_Compare::Root(['Delta'=>1e-9 ]))->IsEqual(0.1+0.2, 0.3));
      $this->Check('delta respected for small'    , !(T_Compare::Root(['Delta'=>1e-20]))->IsEqual(0.1+0.2, 0.3));

      $this->Check('strings case differ'          , !$C->IsEqual('a', 'A'));
      $this->Check('strings case ignored'         , (T_Compare::Root(['CaseSensitive'=>False]))->IsEqual('a', 'A'));
      $this->Check('strings trim ignored'         , (T_Compare::Root(['Trim'=>True]))->IsEqual(' a ', 'a'));

      $this->Check('null equal'                   ,  $C->IsEqual(Null, Null));
      $this->Check('null vs false'                , !$C->IsEqual(Null, False));
      $this->Check('nan equal'                    ,  $C->IsEqual(NAN, NAN));
      $this->Check('inf mismatch'                 , !$C->IsEqual(INF, -INF));

      $this->Check('array equal'                  ,  $C->IsEqual(['a'=>1, 'b'=>[2, 3]], ['a'=>1, 'b'=>[2, 3]]));
      $this->Check('array value differ'           , !$C->IsEqual(['a'=>1], ['a'=>2]));

      $D1=$C->Diff(['a'=>1], ['a'=>2]);

      $this->Check('diff is T_Diff'               , $D1 InstanceOf T_Diff);
      $this->Check('diff has path'                , $D1->Path==='a');

      $D2=$C->Diff(['a'=>1], ['a'=>1]);

      $this->Check('equal diff is T_Diff'         , $D2 InstanceOf T_Diff);
      $this->Check('equal diff state True'        , $D2->State===True);
      $this->Check('equal diff is shared'         , $C->Diff(1, 1)===T_Diff::Equal());

      $D3=$C->Diff(['a'=>1], ['a'=>1, 'b'=>2]);

      $this->Check('missing key reported'         , Str_Contains(\WLib\UnitTest\Report\C_Log::FormatDiff($D3), 'different keys'));
      $this->Check('missing key names'            , Str_Contains(\WLib\UnitTest\Report\C_Log::FormatDiff($D3), '+b'));

      $O1=(Object)['a'=>1, 'b'=>2];
      $O2=(Object)['a'=>1, 'b'=>2];
      $O3=(Object)['a'=>1, 'b'=>3];
      $this->Check('objects equal'                ,  $C->IsEqual($O1, $O2));
      $this->Check('objects differ'               , !$C->IsEqual($O1, $O3));
      $this->Check('object class differs'         , !$C->IsEqual($O1, New ArrayObject([])));
      $this->Check('object identity'              , !(T_Compare::Object(['Identity'=>True]))->IsEqual($O1, $O2));

      $A=New stdClass(); $A->self=$A;
      $B=New stdClass(); $B->self=$B;
      $this->Check('cyclic objects'               , $C->IsEqual($A, $B));

      $this->Check('type cast'                    , T_Compare::Cast('Int')->IsEqual('5', 5));
    }

    Function TestRules()
    {
      $F=T_Compare::Root(['Fields'=>[
        'Price'       =>['Delta'=>0.01],
        'Items.*.Qty' =>['Type'=>'Int'],
        'Id'          =>Fn($e, $a)=> $e===$a? True:'ids differ',
        'Debug'       =>['Skip'=>True],
      ]]);
      $this->Check('field delta ok'               ,  $F->IsEqual(['Price'=>10.0], ['Price'=>10.005]));
      $this->Check('field delta exceeded'         , !$F->IsEqual(['Price'=>10.0], ['Price'=>10.02]));
      $this->Check('path rule cast'               ,  $F->IsEqual(['Items'=>[['Qty'=>'3'], ['Qty'=>4]]], ['Items'=>[['Qty'=>3], ['Qty'=>'4']]]));
      $this->Check('field custom ok'              ,  $F->IsEqual(['Id'=>'x'], ['Id'=>'x']));
      $this->Check('field custom reason'          , !$F->IsEqual(['Id'=>'x'], ['Id'=>'y']));
      $this->Check('custom reason in text'        , Str_Contains(\WLib\UnitTest\Report\C_Log::FormatDiff($F->Diff(['Id'=>'x'], ['Id'=>'y'])), 'ids differ'));
      $this->Check('skip field'                   ,  $F->IsEqual(['Debug'=>1], ['Debug'=>2]));

      $F2=$F->With(['Delta'=>0.5]);
      $this->Check('With copies options'          ,  $F2->IsEqual(['Other'=>10.0], ['Other'=>10.4]));
      $this->Check('With keeps original'          , !$F ->IsEqual(['Other'=>10.0], ['Other'=>10.4]));
      $this->Check('field rule wins over With'    , !$F2->IsEqual(['Price'=>10.0], ['Price'=>10.4]));

      $T=T_Compare::Root(['Types'=>['Float'=>['Delta'=>0.001]]]);
      $this->Check('type rule for floats'         , $T->IsEqual(['x'=>1.0005], ['x'=>1.0]));
      $this->Check('type rule still bounded'      , !$T->IsEqual(['x'=>1.01], ['x'=>1.0]));

      $Any=T_Compare::Root(['Fields'=>['Free'=>['Any'=>True]]]);
      $this->Check('Any field ignored'            , $Any->IsEqual(['Free'=>1], ['Free'=>2]));

      $False=T_Compare::Root(['Fields'=>['Id'=>Fn($e, $a)=>False]]);
      $this->Check('callable returning false'     , !$False->IsEqual(['Id'=>1], ['Id'=>1]));
    }

    Function TestLookups()
    {
      $Root=T_Compare::Root();
      $CN  =T_Number   ::class;
      $CS  =T_String   ::class;
      $CA  =T_Array    ::class;
      $CI  =T_Identity ::class;
      $this->Check('ByType Int    is T_Number'    , $Root->ByType('Int'    ) InstanceOf $CN);
      $this->Check('ByType Float  is T_Number'    , $Root->ByType('Float'  ) InstanceOf $CN);
      $this->Check('ByType String is T_String'    , $Root->ByType('String' ) InstanceOf $CS);
      $this->Check('ByType Array  is T_Array'     , $Root->ByType('Array'  ) InstanceOf $CA);
      $this->Check('ByType Bool   is T_Identity'  , $Root->ByType('Bool'   ) InstanceOf $CI);
      $this->Check('ByType unknown -> Default'    , $Root->ByType('Nope'   ) InstanceOf $CI);
      $this->Check('ByField fallback is self'     , $Root->ByField('Unknown')===$Root);

      $R1=T_Compare::Root();
      $R2=T_Compare::Root();
      $this->Check('Default comparers shared'     , $R1->ByType('Float')===$R2->ByType('Float'));
      $this->Check('Factory Number'               , T_Compare::Number(['Delta'=>0.5]) InstanceOf $CN);
      $this->Check('Factory String'               , T_Compare::String(['CaseSensitive'=>False]) InstanceOf $CS);
      $this->Check('Factory Array'                , T_Compare::Array() InstanceOf $CA);
      $this->Check('Factory Identity'             , T_Compare::Identity() InstanceOf $CI);
      $this->Check('Factory Any'                  , T_Compare::Any() InstanceOf \WLib\UnitTest\Compare\T_Any);
      $this->Check('Factory Object'               , T_Compare::Object(['Identity'=>True]) InstanceOf \WLib\UnitTest\Compare\T_Object);
      $this->Check('Factory Cast'                 , T_Compare::Cast('Int') InstanceOf \WLib\UnitTest\Compare\T_Cast);
      $this->Check('Factory Call'                 , T_Compare::Call(Fn()=>True) InstanceOf \WLib\UnitTest\Compare\T_Call);

      $CmpF=T_Compare::Root(['Fields'=>[
        'Qty'          =>T_Compare::Number(['Delta'=>0.5]),
        'Items.*.Price'=>['Delta'=>0.01],
      ]]);
      $this->Check('ByField returns the rule'     ,  $CmpF->ByField('Qty') InstanceOf $CN);
      $this->Check('ByField Delta is a field'     ,  $CmpF->ByField('Qty')->Delta===0.5);
      $this->Check('ByField returns a node'       ,  $CmpF->ByField('Items') InstanceOf T_Root);
      $this->Check('ByPath returns a node'        ,  $CmpF->ByPath(['Items','0']) InstanceOf T_Root);
      $this->Check('ByPath returns a rule'        ,  $CmpF->ByPath(['Items','2','Price']) InstanceOf $CN);
      $this->Check('ByPath rule Delta'            ,  $CmpF->ByPath(['Items','2','Price'])->Delta===0.01);
      $this->Check('tree rule applies'            ,  $CmpF->IsEqual(['Items'=>[['Price'=>10.0]]], ['Items'=>[['Price'=>10.005]]]));
      $this->Check('tree rule bounded'            , !$CmpF->IsEqual(['Items'=>[['Price'=>10.0]]], ['Items'=>[['Price'=>10.02]]]));

      $CmpA=T_Compare::Root([
        'Fields'=>[
          'Qty'=>T_Compare::Number(['Delta'=>0.5 ]),
          '*'  =>T_Compare::Number(['Delta'=>0.25]),
        ],
      ]);
      $this->Check('ByField exact wins over fallback', $CmpA->ByField('Qty')->Delta===0.5);
      $this->Check('ByField fallback rule'        , $CmpA->ByField('Other')->Delta===0.25);
      $this->Check('fallback rule applied'        , $CmpA->IsEqual(['Other'=>10.0], ['Other'=>10.2]));

      $CmpB=T_Compare::Root(['Fields'=>[
        'Items.*'=>T_Compare::Number(['Delta'=>0.25]),
      ]]);
      $this->Check('fallback node applies at depth', $CmpB->IsEqual(['Items'=>[10.0]], ['Items'=>[10.2]]));

      $Inherit=T_Compare::Root(['Fields'=>['Qty'=>T_Compare::Number(['Delta'=>0.01])]]);
      $this->Check('rule applies at any depth'    , $Inherit->IsEqual(['Items'=>[['Qty'=>10.0]]], ['Items'=>[['Qty'=>10.005]]]));

      $Override=T_Compare::Root(['Fields'=>[
        'Qty'      =>T_Compare::Number(['Delta'=>0.01]),
        'Items.Qty'=>T_Compare::Number(['Delta'=>0.5 ]),
      ]]);
      $this->Check('nested node overrides rule'   , $Override->IsEqual(['Items'=>['Qty'=>10.0]], ['Items'=>['Qty'=>10.4]]));
      $this->Check('root rule outside nested node', $Override->IsEqual(['Qty'=>10.0], ['Qty'=>10.005]));

      $Str=T_Compare::String(['CaseSensitive'=>False]);
      $this->Check('child string standalone'      , $Str->IsEqual('a', 'A'));
      $Num=T_Compare::Number(['Delta'=>0.1]);
      $this->Check('child number standalone'      ,  $Num->IsEqual(1.0, 1.05));
      $this->Check('child number standalone diff' , !$Num->IsEqual(1.0, 1.2 ));
      $this->Check('child format'                 , Str_Contains(\WLib\UnitTest\Report\C_Log::FormatDiff($Num->Diff(1.0, 1.2)), 'delta'));
    }

    Function TestWeak()
    {
      $Target=T_Compare::Root(['Fields'=>['Qty'=>T_Compare::Cast('Int')]]);
      $Rule  =$Target->ByField('Qty');
      $RuleRef=\WeakReference::Create($Rule);
      $Weak=T_Compare::Weak($Target);
      $Weak2=T_Compare::Weak($Target);

      $this->Check('weak delegates'               , $Weak->IsEqual(['Qty'=>'3'], ['Qty'=>3]));
      $this->Check('weak is cached'               , $Weak===$Weak2);

      $Target=Null;
      $Rule=Null;

      $this->Check('weak target is gone'          , $Weak->IsEqual(1, 1)===False);
      $this->Check('weak rule is collected'       , $RuleRef->Get()===Null);
    }

    Function TestNumberIdentity()
    {
      $N=T_Compare::Number();
      $D=$N->Diff(1, 1.0);

      $this->Check('Number identity type warning'  , $D->State===Null && $D->Level==='Warning' && $D->Reason==='Type');
      $this->Check('Number identity ints differ'    , !$N->IsEqual(1, 2) && $N->Diff(1, 2)->Level==='Error');
      $this->Check('Number identity NaN equal'      , $N->IsEqual(NAN, NAN));

      $A=1.0000000000000002; $B=1.0000000000000004;
      $D=$N->Diff($A, $B);

      $this->Check('Number identity float debug'    , $D->Reason==='Float/StrEquals' && IsSet($D->Debug['Bin']));

      $Loose=T_Compare::Number(['Strict'=>False]);
      $this->Check('Number loose stays loose'      , $Loose->IsEqual(1, 1.0));

      $Delta=T_Compare::Number(['Delta'=>0.1]);
      $this->Check('Number delta stays delta'      , $Delta->IsEqual(1, 1.05));
    }

    Function TestIdentity()
    {
      $Root=T_Compare::Root();
      $Id=$Root->ByType('Identity');
      $this->Check('ByType Identity is T_Identity',  $Id InstanceOf T_Identity);
      $this->Check('Identity: 1 vs 1'             ,  $Id->IsEqual(1, 1));
      $this->Check('Identity: 1 vs "1" false'     , !$Id->IsEqual(1, '1'));
      $this->Check('Identity: NaN identical'      ,  $Id->IsEqual(NAN, NAN));
      $this->Check('Identity: INF vs -INF differ' , !$Id->IsEqual(INF, -INF));
      $IE=$Id->Diff(1, 1);
      $this->Check('Identity equal is T_Diff'     , $IE InstanceOf T_Diff && $IE->State===True);
      $A=1.0000000000000002; $B=1.0000000000000004;
      $ND=$Root->ByType('Float')->Diff($A, $B);
      $this->Check('Number float debug on diff'   , IsSet($ND->Debug['Bin']));
      $ID=$Id->Diff($A, $B);
      $this->Check('Identity float debug on diff' , $ID->Reason==='Float/StrEquals' && IsSet($ID->Debug['Bin']));
      $DId=$Id->Diff(1, '1');
      $this->Check('Identity diff level Warning'  , $DId->Level==='Warning');
      $DId=$Id->Diff(1, 2);
      $this->Check('Identity diff level Error'    , $DId->Level==='Error');
      $IId=$Id->Identical(1, '1');
      $this->Check('Identical returns T_Diff'     , $IId InstanceOf T_Diff);
      $this->Check('Identical state Null'         , $IId->State===Null);
      $this->Check('Identical state True'         , $Id->Identical(1, 1)->State===True);
      $this->Check('Identity rule by name'        ,  (T_Compare::Root(['Fields'=>['Id'=>'Identity']]))->IsEqual(['Id'=>1], ['Id'=> 1 ]));
      $this->Check('Identity rule rejects "1"'    , !(T_Compare::Root(['Fields'=>['Id'=>'Identity']]))->IsEqual(['Id'=>1], ['Id'=>'1']));
    }

    Function TestFormatting()
    {
      $C=T_Compare::Root();
      $Text=\WLib\UnitTest\Report\C_Log::FormatDiff($C->Diff(1, 2));
      $this->Check('int diff stays inline'          , Str_Contains($Text, 'expected: 1') && Str_Contains($Text, 'actual: 2') && !Str_Contains($Text, "\n"));

      $Text=\WLib\UnitTest\Report\C_Log::FormatDiff($C->Diff("a\nb", "a\nc"));
      $this->Check('multiline string breaks lines'  , Str_Contains($Text, "expected:\na\nb") && Str_Contains($Text, "actual:\na\nc"));

      $Text=\WLib\UnitTest\Report\C_Log::FormatDiff($C->Diff("\xFF\xFE\x00\x01", "\xFF\xFE\x00\x02"));
      $this->Check('binary string uses HexDump'     , Str_Contains($Text, '0000: ff fe 00 01'));

      $Text=\WLib\UnitTest\Report\C_Log::FormatDiff($C->Diff(['a'=>1], ['a'=>1, 'b'=>2]));
      $this->Check('array diff uses multiline dump' , Str_Contains($Text, "expected:\n[") && Str_Contains($Text, "'a'=>1") && Str_Contains($Text, "actual:\n["));

      $Text=\WLib\UnitTest\Report\C_Log::FormatDiff($C->Diff(Null, False));
      $this->Check('types shown when different'     , Str_Contains($Text, 'expected (null):') && Str_Contains($Text, 'actual (boolean):'));
    }
  }
