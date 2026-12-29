<?
  Use WLib\UnitTest\Attr\A_Skip              As Skip              ;
  Use WLib\UnitTest\Attr\A_ExpectedException As ExpectedException ;
  Use WLib\UnitTest\Attr\A_DataProvider      As DataProvider      ;
  Use WLib\UnitTest\Attr\A_Group             As Group             ;
  Use WLib\UnitTest\Attr\A_Tag               As Tag               ; 
  Use WLib\UnitTest\Attr\A_Depends           As Depends           ;

  Use \WLib\UnitTest\Assert;

  #[Group('all')]
  #[Tag('fixture')]
  Class Test_UnitTest_Attr_Sample Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    #[DataProvider('ProvideAdd')]
    Function TestAdd($A, $B, $Expected)
    {
      Return Assert::Equals($Expected, $A+$B, 'add '.$A.'+'.$B);
    }

    Static Function ProvideAdd():Array
    {
      Return [
        'one'=>[1, 2, 3],
        'two'=>[2, 3, 5],
      ];
    }

    #[DataProvider('ProvidePartial')]
    Function TestPartialArgs($A, $B, $Value)
    {
      Return Assert::Same(6, $A+$B+$Value, 'partial args');
    }

    Static Function ProvidePartial():Array
    {
      Return [
        'part'=>['A'=>1],
      ];
    }

    #[Skip('not ready')]
    Function TestSkipped()
    {
      Return Assert::True(False);
    }

    #[ExpectedException(\RuntimeException::class, 'boom', 7)]
    Function TestExpected()
    {
      Throw New \RuntimeException('boom', 7);
    }

    #[ExpectedException(\RuntimeException::class, 'other')]
    Function TestExpectedMismatch()
    {
      Throw New \RuntimeException('boom', 7);
    }

    #[Group('math')]
    #[Tag('fast')]
    Function TestGrouped()
    {
      Return Assert::True(True, 'grouped ok');
    }

    #[Depends('TestGrouped')]
    Function TestAfter()
    {
      Return Assert::True(True, 'after dependency');
    }

    #[Depends('TestSkipped')]
    Function TestAfterSkipped()
    {
      Return Assert::True(True);
    }

    #[ExpectedException(\RuntimeException::class, '/^bo+m$/', Null, True)]
    Function TestRegexExpected()
    {
      Throw New \RuntimeException('boom', 9);
    }

    #[Depends('TestMissingDependency')]
    Function TestUnknownDependency()
    {
      Return Assert::True(True);
    }

    #[Depends('TestCycleB')]
    Function TestCycleA()
    {
      Return Assert::True(True);
    }

    #[Depends('TestCycleA')]
    Function TestCycleB()
    {
      Return Assert::True(True);
    }
  }
