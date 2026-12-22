<?
  Use WLib\UnitTest\Attr\A_Skip              As Skip              ;
  Use WLib\UnitTest\Attr\A_ExpectedException As ExpectedException ;
  Use WLib\UnitTest\Attr\A_DataProvider      As DataProvider      ;
  Use WLib\UnitTest\Attr\A_Group             As Group             ;
  Use WLib\UnitTest\Attr\A_Tag               As Tag               ; 
  Use WLib\UnitTest\Attr\A_Depends           As Depends           ;

  #[Group('all')]
  #[Tag('fixture')]
  Class Test_UnitTest_Attr_Sample Extends C_UnitTest_Case
  {
    Const Is_Fixture=True;

    #[DataProvider('ProvideAdd')]
    Function TestAdd($A, $B, $Expected)
    {
      Return $this->AssertEquals($Expected, $A+$B, 'add '.$A.'+'.$B);
    }

    Static Function ProvideAdd():Array
    {
      Return [
        'one'=>[1, 2, 3],
        'two'=>[2, 3, 5],
      ];
    }

    #[Skip('not ready')]
    Function TestSkipped()
    {
      Return $this->AssertTrue(False);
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
      Return $this->AssertTrue(True, 'grouped ok');
    }

    #[Depends('TestGrouped')]
    Function TestAfter()
    {
      Return $this->AssertTrue(True, 'after dependency');
    }

    #[Depends('TestSkipped')]
    Function TestAfterSkipped()
    {
      Return $this->AssertTrue(True);
    }

    #[ExpectedException(\RuntimeException::class, '/^bo+m$/', Null, True)]
    Function TestRegexExpected()
    {
      Throw New \RuntimeException('boom', 9);
    }
  }
