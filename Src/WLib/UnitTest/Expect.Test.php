<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Type('/UnitTest/Compare'          );
  $this->Load_Type('/UnitTest/Compare/Root'     );
  $this->Load_Type('/UnitTest/Compare/Number'   );
  $this->Load_Type('/UnitTest/Compare/Any'      );
  $this->Load_Class('/UnitTest/Expect/Factory'  );

  Use WLib\UnitTest\T_Compare;
  Use WLib\UnitTest\T_Expect;
  Use WLib\UnitTest\Compare\T_Diff;
  Use WLib\UnitTest\Compare\T_Root As TCompareRoot;
  Use WLib\UnitTest\Expect\C_Factory;

  Class T_Test_Expect_Always Extends T_Expect
  {
    Const Type ='Test';
    Const Name ='Always';
    Const Names=['Always'];

    Static Function Create(Array $Args):T_Expect
    {
      Return New Self();
    }

    Function Match($Actual, String $Path, TCompareRoot $Root):T_Diff
    {
      Return $this->_Pass();
    }

    Function Describe():Array { Return ['always']; }

    Function ToArray():Array { Return [Self::Name]; }
  }

  Class Test_UnitTest_Expect Extends C_UnitTest_Case
  {
    Function Check($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Res   =$this->AssertTrue($Cond, $Name);
      $Assert->SetContext($Old);
      Return $Res;
    }

    Function Throws(Callable $Fn):Bool
    {
      Try { $Fn(); }
      Catch(\Throwable $Ex) { Return True; }
      Return False;
    }

    Function TestMatchers()
    {
      $C=T_Compare::Root();
      $Even=T_Expect::Predicate(Fn($V)=>Is_Int($V) && $V%2===0, 'an even integer');

      $this->Check('Is Number int'                , $C->IsEqual(T_Expect::Is('Number'), 4));
      $this->Check('Is Number float'              , $C->IsEqual(T_Expect::Is('Number'), 4.5));
      $Ok=$C->IsEqual(T_Expect::Is('Int'), 4.5);

      $this->Check('Is Int rejects float'         , !$Ok);
      $this->Check('Is Int or Float'              , $C->IsEqual(T_Expect::Is('Int', 'Float'), 4.5));
      $this->Check('Is String'                    , $C->IsEqual(T_Expect::Is('String'), 'x'));
      $this->Check('Is List'                      , $C->IsEqual(T_Expect::Is('List'), [1, 2]));
      $this->Check('Is Map'                       , $C->IsEqual(T_Expect::Is('Map'), ['a'=>1]));
      $Ok=$C->IsEqual(T_Expect::Is('Map'), [1, 2]);

      $this->Check('Is Map rejects list'          , !$Ok);
      $this->Check('Is Callable'                  , $C->IsEqual(T_Expect::Is('Callable'), 'strlen'));
      $this->Check('Is Iterable'                  , $C->IsEqual(T_Expect::Is('Iterable'), [1]));
      $this->Check('Is Countable'                 , $C->IsEqual(T_Expect::Is('Countable'), [1]));
      $this->Check('Is rejects wrong type'        , !$C->IsEqual(T_Expect::Is('Int'), '4'));
      $this->Check('Is rejects unknown type'      , $this->Throws(Fn()=>T_Expect::Is('Nope')));

      $this->Check('Positive int'                 , $C->IsEqual(T_Expect::Positive(), 1));
      $this->Check('Positive rejects zero'        , !$C->IsEqual(T_Expect::Positive(), 0));
      $this->Check('Positive rejects NaN'         , !$C->IsEqual(T_Expect::Positive(), NAN));

      $this->Check('Predicate even'                , $C->IsEqual($Even, 4));
      $this->Check('Predicate odd'                 , !$C->IsEqual($Even, 3));
      $this->Check('Predicate describe'            , $Even->Describe()===['an even integer']);
      $this->Check('Predicate failure reason'      , $C->Diff($Even, 3)->Reason==='predicate failed: an even integer');

      $this->Check('Contains string'               , $C->IsEqual(T_Expect::Contains('Lib'), 'WLib'));
      $this->Check('Contains array'                , $C->IsEqual(T_Expect::Contains(2), [1, 2, 3]));
      $this->Check('Contains array strict'         , !$C->IsEqual(T_Expect::Contains(2), ['2']));
      $this->Check('Contains rejects int'          , !$C->IsEqual(T_Expect::Contains(2), 2));
      $this->Check('StringContains'                , $C->IsEqual(T_Expect::StringContains('Lib'), 'WLib'));
      $this->Check('StringContains rejects array'  , !$C->IsEqual(T_Expect::StringContains(1), [1]));
      $this->Check('ArrayContains'                 , $C->IsEqual(T_Expect::ArrayContains(2), [1, 2, 3]));
      $this->Check('ArrayContains rejects string'  , !$C->IsEqual(T_Expect::ArrayContains('Lib'), 'WLib'));

      $this->Check('HasKey array'                  , $C->IsEqual(T_Expect::HasKey('a'), ['a'=>1]));
      $this->Check('HasKey array rejects'          , !$C->IsEqual(T_Expect::HasKey('b'), ['a'=>1]));
      $this->Check('HasKey ArrayAccess'            , $C->IsEqual(T_Expect::HasKey('x'), New \ArrayObject(['x'=>1])));
      $this->Check('HasKey rejects int'            , !$C->IsEqual(T_Expect::HasKey('a'), 1));

      $this->Check('Regex'                         , $C->IsEqual(T_Expect::Regex('/^a.+z$/i'), 'AbCz'));
      $this->Check('Regex rejects'                 , !$C->IsEqual(T_Expect::Regex('/^a.+z$/i'), 'abc'));
      $this->Check('Regex rejects non-string'      , !$C->IsEqual(T_Expect::Regex('/a/'), 1));

      $Obj=New \ArrayObject([]);
      $this->Check('InstanceOf class'              , $C->IsEqual(T_Expect::InstanceOf(\ArrayObject::class), $Obj));
      $this->Check('InstanceOf interface'          , $C->IsEqual(T_Expect::InstanceOf(\IteratorAggregate::class), $Obj));
      $Ok=$C->IsEqual(T_Expect::InstanceOf(\stdClass::class), $Obj);

      $this->Check('InstanceOf rejects class'      , !$Ok);
      $this->Check('Is class'                      , $C->IsEqual(T_Expect::Is(\ArrayObject::class), $Obj));
      $this->Check('Is underscore class'           , $C->IsEqual(T_Expect::Is('C_UnitTest_Case'), $this));
      $this->Check('Is rejects wrong class'        , !$C->IsEqual(T_Expect::Is(\stdClass::class), $Obj));

      $this->Check('Equals'                        , $C->IsEqual(T_Expect::Equals(4), 4));
      $this->Check('Equals rejects string'         , !$C->IsEqual(T_Expect::Equals(4), '4'));
      $this->Check('NotEquals'                     , $C->IsEqual(T_Expect::NotEquals(4), 5));
      $this->Check('Greater'                       , $C->IsEqual(T_Expect::Greater(4), 5));
      $Ok=$C->IsEqual(T_Expect::Greater(4), 4);

      $this->Check('Greater rejects equal'         , !$Ok);
      $this->Check('GreaterOrEqual'                , $C->IsEqual(T_Expect::GreaterOrEqual(4), 4));
      $this->Check('Less'                          , $C->IsEqual(T_Expect::Less(4), 3));
      $this->Check('LessOrEqual'                   , $C->IsEqual(T_Expect::LessOrEqual(4), 4));
      $this->Check('Between inside'                , $C->IsEqual(T_Expect::Between(1, 5), 3));
      $this->Check('Between edge'                  , $C->IsEqual(T_Expect::Between(1, 5), 5));
      $Ok=$C->IsEqual(T_Expect::Between(1, 5), 6);

      $this->Check('Between rejects'               , !$Ok);

      $D=$C->Diff(T_Expect::Between(1, 5), 6);

      $this->Check('Between reason is array'       , Is_Array($D->Reason));
      $this->Check('Between reason logger format'  , Str_Contains($C->Format($D), 'not between 1 and 5'));

      $D=$C->Diff(T_Expect::Equals(4), 5);

      $this->Check('Equals reason is array'        , Is_Array($D->Reason));
      $this->Check('Equals reason logger format'   , Str_Contains($C->Format($D), 'not equal to 4'));
      $this->Check('Greater string'                , $C->IsEqual(T_Expect::Greater('a'), 'b'));
      $this->Check('Less string'                   , $C->IsEqual(T_Expect::Less('c'), 'a'));
      $this->Check('GreaterOrEqual string'         , $C->IsEqual(T_Expect::GreaterOrEqual('b'), 'b'));
      $this->Check('LessOrEqual string'            , $C->IsEqual(T_Expect::LessOrEqual('b'), 'b'));
      $this->Check('Between string'                , $C->IsEqual(T_Expect::Between('a', 'c'), 'b'));
      $this->Check('Greater array'                 , $C->IsEqual(T_Expect::Greater([1, 1]), [1, 2]));
      $this->Check('Less array'                    , $C->IsEqual(T_Expect::Less([1, 3]), [1, 2]));
      $this->Check('Between array'                 , $C->IsEqual(T_Expect::Between([1], [3]), [2]));

      $this->Check('Sign =='                       , $C->IsEqual(T_Expect::FromArray(['==', 4]), 4));
      $this->Check('Sign !='                       , $C->IsEqual(T_Expect::FromArray(['!=', 4]), 5));
      $this->Check('Sign >'                        , $C->IsEqual(T_Expect::FromArray(['>', 4]), 5));
      $this->Check('Sign >='                       , $C->IsEqual(T_Expect::FromArray(['>=', 4]), 4));
      $this->Check('Sign <'                        , $C->IsEqual(T_Expect::FromArray(['<', 4]), 3));
      $this->Check('Sign <='                       , $C->IsEqual(T_Expect::FromArray(['<=', 4]), 4));
      $this->Check('Latin Greater'                 , $C->IsEqual(T_Expect::FromArray(['Greater', 4]), 5));
      $this->Check('Typed Compare.>'               , $C->IsEqual(T_Expect::FromArray(['Compare.>', 4]), 5));
      $this->Check('Typed Type.Is'                 , $C->IsEqual(T_Expect::FromArray(['Type.Is', 'Int']), 4));
      $this->Check('Typed StringContains'          , $C->IsEqual(T_Expect::FromArray(['String.StringContains', 'Lib']), 'WLib'));
      $this->Check('Typed ArrayContains'           , $C->IsEqual(T_Expect::FromArray(['Array.ArrayContains', 2]), [1, 2]));

      $D=$C->Diff($Even, 3);
      $this->Check('Failure is T_Diff'             , $D InstanceOf T_Diff && !$D->IsEqual());
      $this->Check('Diff Expected is matcher'      , $D->Expected InstanceOf T_Expect);
      $this->Check('Format uses Describe'          , Str_Contains($C->Format($C->Diff(T_Expect::Contains('x'), 'abc')), 'contains'));
      $this->Check('Success is T_Diff'             , $C->Diff($Even, 4) InstanceOf T_Diff);

      $this->Check('Regex invalid pattern'         , $this->Throws(Fn()=>T_Expect::Regex('/(/')));
      $this->Check('InstanceOf unknown class'      , $this->Throws(Fn()=>T_Expect::InstanceOf('NoSuchClass')));
      $this->Check('Predicate invalid callable'    , $this->Throws(Fn()=>T_Expect::Predicate(1, 'x')));
      $this->Check('Predicate needs description'   , $this->Throws(Fn()=>T_Expect::Predicate(Fn()=>True, '')));
      $this->Check('Between reversed bounds'       , $this->Throws(Fn()=>T_Expect::Between(5, 1)));
    }

    Function TestComposition()
    {
      $C=T_Compare::Root();
      $Even=T_Expect::Predicate(Fn($V)=>Is_Int($V) && $V%2===0, 'an even integer');
      $EvenPositive=T_Expect::And([T_Expect::Positive(), $Even]);

      $this->Check('And passes'                    , $C->IsEqual($EvenPositive, 4));
      $this->Check('And rejects first'             , !$C->IsEqual($EvenPositive, -2));
      $this->Check('And rejects second'            , !$C->IsEqual($EvenPositive, 3));

      $Or=T_Expect::Or([T_Expect::Contains('foo'), T_Expect::Regex('/bar/')]);
      $this->Check('Or first'                      , $C->IsEqual($Or, 'foo'));
      $this->Check('Or second'                     , $C->IsEqual($Or, 'xxbarxx'));
      $this->Check('Or rejects'                    , !$C->IsEqual($Or, 'baz'));

      $Not=T_Expect::Not($Even);
      $this->Check('Not passes'                    , $C->IsEqual($Not, 3));
      $this->Check('Not rejects'                   , !$C->IsEqual($Not, 4));

      $this->Check('Empty And passes'              , $C->IsEqual(T_Expect::And([]), 1));
      $this->Check('Empty Or rejects'              , !$C->IsEqual(T_Expect::Or([]), 1));

      $Rule=T_Expect::And([
        T_Expect::Is('Number'),
        T_Expect::Or([
          T_Expect::Not(T_Expect::Positive()),
          $Even,
        ]),
      ]);
      $this->Check('Rule passes negative odd'      , $C->IsEqual($Rule, -3));
      $this->Check('Rule passes positive even'     , $C->IsEqual($Rule, 4));
      $this->Check('Rule rejects positive odd'     , !$C->IsEqual($Rule, 3));
      $this->Check('Rule rejects string'           , !$C->IsEqual($Rule, '4'));

      $D=$C->Diff($Or, 'baz');
      $this->Check('Or none reason'                , $D->Reason==='none of the expectations matched');
      $this->Check('Or stores child reasons'       , IsSet($D->Debug[0]) && IsSet($D->Debug[1]));
      $this->Check('Composition Describe'          , Is_Array($Or->Describe()) && Str_Contains(Implode('', $Or->Describe()), 'any of'));
      $this->Check('And validates list'            , $this->Throws(Fn()=>T_Expect::And([1])));
    }

    Function TestArrayTree()
    {
      $C=T_Compare::Root();
      $Spec=[
        'And',
        ['Or', ['Contains', 'foo'], ['Regex', '/bar/']],
        ['Is', 'Number', 'Float'],
        ['InstanceOf', \ArrayObject::class],
        ['HasKey', 'x'],
        ['Between', 1, 5],
        ['Not', ['Positive']],
      ];
      $Tree=T_Expect::FromArray($Spec);

      $this->Check('FromArray builds'              , $Tree InstanceOf T_Expect);
      $this->Check('FromArray roundtrip'           , $Tree->ToArray()===$Spec);
      $this->Check('FromArray matches'             , $C->IsEqual(T_Expect::FromArray(['Is', 'Number']), 4));
      $this->Check('FromArray Not'                 , $C->IsEqual(T_Expect::FromArray(['Not', ['Positive']]), -1));
      $this->Check('Signs in ToArray'              , T_Expect::FromArray(['Greater', 4])->ToArray()===['>', 4]);
      $this->Check('Equals ToArray sign'           , T_Expect::Equals(4)->ToArray()===['==', 4]);
      $this->Check('Between ToArray'               , T_Expect::Between(1, 5)->ToArray()===['Between', 1, 5]);

      $Pred=T_Expect::FromArray(['Predicate', Fn($V)=>$V>0, 'positive']);
      $this->Check('FromArray Predicate'           , $C->IsEqual($Pred, 1));
      $this->Check('Predicate not exportable'      , $this->Throws(Fn()=>$Pred->ToArray()));
      $this->Check('FromArray unknown name'        , $this->Throws(Fn()=>T_Expect::FromArray(['Nope'])));

      C_Factory::Get()->Register(T_Test_Expect_Always::class);
      $Custom=T_Expect::FromArray(['Test.Always']);
      $this->Check('Factory custom class'          , $Custom InstanceOf T_Test_Expect_Always);
      $this->Check('Factory custom matches'        , $C->IsEqual($Custom, 1));
    }

    Function TestIntegration()
    {
      $C=T_Compare::Root();
      $Even=T_Expect::Predicate(Fn($V)=>Is_Int($V) && $V%2===0, 'an even integer');
      $Expected=[
        'name' =>T_Expect::Contains('Lib'),
        'count'=>T_Expect::And([T_Expect::Positive(), $Even]),
      ];
      $this->Check('Matcher in array'              , $C->IsEqual($Expected, ['name'=>'WLib', 'count'=>4]));
      $this->Check('Matcher in array fails'        , !$C->IsEqual($Expected, ['name'=>'WLib', 'count'=>3]));

      $D=$C->Diff($Expected, ['name'=>'WLib', 'count'=>3]);
      $this->Check('Nested matcher path'           , $D->Path==='count');

      $Rule=T_Compare::Root(['Fields'=>['count'=>T_Compare::Any()]]);
      $this->Check('Matcher wins over Field rule'  , !$Rule->IsEqual(['count'=>$Even], ['count'=>3]));
    }
  }
?>
